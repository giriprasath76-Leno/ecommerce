<?php

namespace App\Http\Controllers;

use App\Models\ProductCertificate;
use App\Models\ProductMedia;
use App\Services\PublicCatalogue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogueFilesController
{
    public function image(string $file, PublicCatalogue $catalogue): StreamedResponse
    {
        $url = '/catalogue-media/'.$file;
        $published = ProductMedia::query()
            ->where('status', 'active')
            ->where(fn ($query) => $query->where('path', $url)->orWhere('small_path', $url))
            ->whereIn('product_id', $catalogue->products()->select('id'))
            ->where(fn ($query) => $query->whereNull('variant_id')->orWhereHas('variant', fn ($variant) => $variant->where('is_active', true)))
            ->exists();
        $disk = Storage::disk('local');
        abort_unless($published && $disk->exists('catalogue-media/'.$file), 404);

        return $disk->response('catalogue-media/'.$file, $file, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function certificate(Request $request, ProductCertificate $certificate): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('catalogue.certificates'), 403);
        $path = $certificate->document_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->download($path, 'certificate-'.$certificate->id.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
