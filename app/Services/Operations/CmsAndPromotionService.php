<?php

namespace App\Services\Operations;

use App\Models\CmsPage;
use App\Models\CmsPublication;
use App\Models\CmsVersion;
use App\Models\Coupon;
use App\Models\User;
use App\Services\Commerce\CommerceException;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CmsAndPromotionService
{
    private const ALLOWED_TAGS = ['p', 'h2', 'h3', 'ul', 'ol', 'li', 'strong', 'em', 'br', 'a', 'blockquote'];

    public function __construct(private OperationsAuditService $audit) {}

    public function sanitizeHtml(string $html): string
    {
        $trimmed = trim($html);
        if ($trimmed === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="cms-root">'.$trimmed.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('cms-root');
        if ($root === null) {
            return e(strip_tags($trimmed));
        }

        $this->cleanNode($root);
        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /** @param array<string, mixed> $input */
    public function saveDraft(string $slug, array $input, User $author): CmsVersion
    {
        $normalizedSlug = Str::slug($slug);
        if ($normalizedSlug === '') {
            throw new CommerceException('invalid_slug', 'Provide a valid CMS page slug.');
        }

        return DB::transaction(function () use ($normalizedSlug, $input, $author): CmsVersion {
            $page = CmsPage::query()->firstOrCreate(
                ['slug' => $normalizedSlug],
                ['title' => trim((string) $input['title'])],
            );
            $lockedPage = CmsPage::query()->lockForUpdate()->findOrFail($page->id);
            $nextVersion = ((int) CmsVersion::query()->where('cms_page_id', $lockedPage->id)->max('version_number')) + 1;

            $version = CmsVersion::create([
                'cms_page_id' => $lockedPage->id,
                'version_number' => $nextVersion,
                'title' => trim((string) $input['title']),
                'body_html' => $this->sanitizeHtml((string) $input['body_html']),
                'static_fallback_text' => trim((string) $input['static_fallback_text']),
                'seo_title' => isset($input['seo_title']) ? trim((string) $input['seo_title']) : null,
                'seo_description' => isset($input['seo_description']) ? trim((string) $input['seo_description']) : null,
                'status' => 'draft',
                'created_by' => $author->id,
                'created_at' => now()->utc(),
            ]);

            $this->audit->record(
                $author,
                'cms_draft_created',
                'cms_version',
                $version->id,
                null,
                ['slug' => $lockedPage->slug, 'version_number' => $nextVersion],
                (string) ($input['reason'] ?? 'Saved CMS draft revision'),
            );

            return $version;
        });
    }

    public function publish(CmsPage $page, CmsVersion $version, User $actor, string $reason, string $action = 'publish'): CmsPage
    {
        if (! in_array($action, ['publish', 'rollback'], true)) {
            throw new CommerceException('invalid_cms_action', 'CMS publication action must be publish or rollback.');
        }

        return DB::transaction(function () use ($page, $version, $actor, $reason, $action): CmsPage {
            $lockedPage = CmsPage::query()->lockForUpdate()->findOrFail($page->id);
            if ($version->cms_page_id !== $lockedPage->id) {
                throw new CommerceException('cms_version_mismatch', 'The selected revision does not belong to this CMS page.', 409);
            }

            $before = ['published_version_id' => $lockedPage->published_version_id];
            $lockedPage->title = $version->title;
            $lockedPage->published_version_id = $version->id;
            $lockedPage->save();

            CmsPublication::create([
                'cms_page_id' => $lockedPage->id,
                'cms_version_id' => $version->id,
                'action' => $action,
                'actor_id' => $actor->id,
                'reason' => trim($reason),
                'created_at' => now()->utc(),
            ]);

            $this->audit->record(
                $actor,
                'cms_'.$action,
                'cms_page',
                $lockedPage->id,
                $before,
                ['published_version_id' => $version->id, 'version_number' => $version->version_number],
                $reason,
            );

            return $lockedPage->fresh(['publishedVersion', 'versions']);
        });
    }

    /** @param array<string, mixed> $input */
    public function upsertCoupon(array $input, User $actor, string $reason, ?Coupon $coupon = null): Coupon
    {
        return DB::transaction(function () use ($input, $actor, $reason, $coupon): Coupon {
            $before = $coupon?->attributesToArray();
            $code = Str::upper(trim((string) $input['code']));
            $record = $coupon !== null
                ? Coupon::query()->lockForUpdate()->findOrFail($coupon->id)
                : new Coupon;

            $record->fill([
                'code' => $code,
                'type' => $input['type'],
                'value' => (string) $input['value'],
                'min_subtotal' => (string) ($input['min_subtotal'] ?? '0.00'),
                'max_discount' => isset($input['max_discount']) && $input['max_discount'] !== '' ? (string) $input['max_discount'] : null,
                'starts_at' => $input['starts_at'] ?? null,
                'ends_at' => $input['ends_at'] ?? null,
                'usage_limit' => isset($input['usage_limit']) && $input['usage_limit'] !== '' ? (int) $input['usage_limit'] : null,
                'is_active' => (bool) ($input['is_active'] ?? true),
            ]);
            $record->save();

            $this->audit->record(
                $actor,
                $coupon === null ? 'promotion_created' : 'promotion_updated',
                'coupon',
                $record->id,
                $before,
                $record->attributesToArray(),
                $reason,
            );

            return $record;
        });
    }

    private function cleanNode(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg'], true)) {
                $parent->removeChild($child);

                continue;
            }

            $this->cleanNode($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            $attrs = [];
            foreach ($child->attributes as $attr) {
                $attrs[] = $attr->name;
            }
            foreach ($attrs as $attrName) {
                if ($tag === 'a' && strtolower($attrName) === 'href') {
                    $href = trim($child->getAttribute($attrName));
                    if (! preg_match('/^(https?:\/\/|\/)/i', $href)) {
                        $child->removeAttribute($attrName);
                    } else {
                        $child->setAttribute('rel', 'noopener noreferrer');
                    }

                    continue;
                }
                $child->removeAttribute($attrName);
            }
        }
    }
}
