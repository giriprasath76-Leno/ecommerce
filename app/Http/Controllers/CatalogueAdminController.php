<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogueWriteRequest;
use App\Models\MetalGrade;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\CatalogueAudit;
use App\Services\CatalogueMediaUpload;
use App\Services\InventoryConflict;
use App\Services\InventoryService;
use App\Services\Pricing\PriceRuleVersionService;
use App\Services\Pricing\PriceUnavailable;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\RateVersionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class CatalogueAdminController
{
    public function modules(Request $request): JsonResponse
    {
        $user = $request->user();
        $modules = [];
        foreach (config('catalogue_admin') as $key => $module) {
            if (! $user->hasPermission($module['read'])) {
                continue;
            }

            $write = $module['write'] ?? null;
            $canWrite = $write && $user->hasPermission($write);
            $modules[] = [
                'key' => $key, 'title' => $module['title'], 'columns' => $module['columns'],
                'fields' => $this->fields($module['rules']),
                'create' => $key === 'products' ? $user->hasPermission('catalogue.create') : $canWrite,
                'update' => $canWrite && ! ($module['append_only'] ?? false),
            ];
        }

        return response()->json($modules);
    }

    public function index(Request $request, string $module): JsonResponse
    {
        $definition = config('catalogue_admin.'.$module);
        abort_unless(is_array($definition), 404);
        abort_unless($request->user()->hasPermission($definition['read']), 403);
        if ($module === 'price-preview') {
            return response()->json(['data' => [], 'current_page' => 1, 'last_page' => 1, 'total' => 0]);
        }

        if (isset($definition['model'])) {
            $query = $definition['model']::query()->latest('id');
            if ($module === 'products') {
                $query->with('collections:id');
            }
            $page = $query->paginate(20)->through(function (Model $model) use ($definition, $module) {
                $row = Arr::only($model->attributesToArray(), [...array_keys($definition['rules']), ...$definition['columns'], 'id']);
                if ($module === 'products') {
                    $row['collection_ids'] = $model->collections->modelKeys();
                }

                return $row;
            });
        } else {
            $id = $module === 'inventory' ? 'variant_id' : 'id';
            $page = DB::table($definition['table'])->select($definition['columns'])->orderByDesc($id)->paginate(20);
        }

        return response()->json($page);
    }

    public function write(CatalogueWriteRequest $request, string $module, ?int $id = null): JsonResponse
    {
        $data = $request->validated();
        if ($module === 'price-preview') {
            try {
                $quote = app(PricingService::class)->calculate(ProductVariant::findOrFail($data['variant_id']), (int) $data['quantity']);

                return response()->json(['data' => $quote]);
            } catch (PriceUnavailable $exception) {
                return response()->json(['message' => $exception->getMessage()], 409);
            }
        }

        $written = [];
        try {
            return DB::transaction(function () use ($request, $module, $data, $id, &$written): JsonResponse {
                $reason = $data['reason'];
                $input = Arr::except($data, ['reason', 'file', 'collection_ids']);
                $before = null;
                if ($module === 'inventory') {
                    $record = app(InventoryService::class)->adjust(
                        ProductVariant::findOrFail($input['variant_id']), $input['key'], $input['action'],
                        (int) $input['quantity'], $reason, $request->user(), $input['serial'] ?? null,
                        $input['location'] ?? null, $input['certificate_id'] ?? null, $input['hallmark'] ?? null,
                    );

                    // The stock ledger already records both state and actor, including replay identity.
                    return response()->json(['data' => $record], 201);
                }
                if ($module === 'rates') {
                    $record = app(RateVersionService::class)->publish(
                        MetalGrade::findOrFail($input['metal_grade_id']), $input, $request->user(),
                    );
                } elseif ($module === 'price-rules') {
                    $record = app(PriceRuleVersionService::class)->publish(
                        ProductVariant::findOrFail($input['variant_id']), array_filter($input, fn ($value) => $value !== null), $request->user(),
                    );
                } elseif ($module === 'making-defaults') {
                    $scope = isset($input['product_id'])
                        ? Product::findOrFail($input['product_id']) : ProductCategory::findOrFail($input['category_id']);
                    $record = app(PriceRuleVersionService::class)->publishMakingDefault($scope, $input, $request->user());
                } else {
                    $model = $request->definition()['model'];
                    $record = $id ? $model::query()->lockForUpdate()->findOrFail($id) : new $model;
                    $before = $id ? $record->attributesToArray() : null;
                    $this->checkRecord($record, $input, $request);
                    if ($module === 'media') {
                        if (($input['status'] ?? '') === 'active') {
                            abort_unless($request->user()->hasPermission('catalogue.publish'), 403);
                        }
                        if ($request->hasFile('file')) {
                            $input += app(CatalogueMediaUpload::class)->image($request->file('file'), $written);
                        }
                    }
                    if ($module === 'certificates' && $request->hasFile('file')) {
                        $file = $request->file('file')->storeAs('catalogue-certificates', Str::uuid().'.pdf', 'local');
                        abort_unless(is_string($file), 500);
                        $written[] = $file;
                        $input['document_path'] = $file;
                    }
                    $record->forceFill($input)->save();
                    if ($record instanceof Product && array_key_exists('collection_ids', $data)) {
                        $record->collections()->sync($data['collection_ids'] ?? []);
                    }
                }

                app(CatalogueAudit::class)->record(
                    $request->user(), $module, $record->getKey(), $id ? 'updated' : 'created',
                    $before, $record->attributesToArray(), $reason,
                );

                return response()->json(['data' => $record], $id ? 200 : 201);
            });
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($written);
            throw ValidationException::withMessages(['record' => 'A record with this identifier or version already exists.']);
        } catch (InventoryConflict $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['record' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($written);
            throw $exception;
        }
    }

    private function fields(array $rules): array
    {
        $fields = [];
        foreach ($rules as $key => $rule) {
            if (str_contains($key, '.')) {
                continue;
            }
            preg_match('/(?:^|\|)in:([^|]+)/', $rule, $options);
            $type = match (true) {
                $key === 'file' => 'file',
                isset($options[1]) => 'select',
                str_contains($rule, '|boolean') || $rule === 'boolean' => 'checkbox',
                str_contains($rule, '|date') => 'date',
                str_contains($rule, '|array') => 'json',
                str_contains($key, 'description') => 'textarea',
                default => 'text',
            };
            $fields[] = [
                'key' => $key, 'label' => Str::headline($key), 'type' => $type,
                'options' => isset($options[1]) ? explode(',', $options[1]) : [],
                'required' => str_starts_with($rule, 'required|'),
            ];
        }

        return $fields;
    }

    private function checkRecord(Model $record, array $input, Request $request): void
    {
        if (isset($input['variant_id'], $input['product_id']) && ! ProductVariant::query()
            ->whereKey($input['variant_id'])->where('product_id', $input['product_id'])->exists()) {
            throw ValidationException::withMessages(['variant_id' => 'Select a variant belonging to this product.']);
        }
        if (isset($input['status']) && $record->status !== $input['status']) {
            if ($input['status'] === 'archived') {
                abort_unless($request->user()->hasPermission('catalogue.archive'), 403);
            } elseif ($input['status'] === 'active' || $record->status === 'active') {
                abort_unless($request->user()->hasPermission('catalogue.publish'), 403);
            }
        }
        if ($record instanceof ProductVariant && $record->exists
            && ($record->stock_mode !== $input['stock_mode'] || $record->product_id !== (int) $input['product_id'])
            && StockMovement::query()->where('variant_id', $record->id)->exists()) {
            throw ValidationException::withMessages(['stock_mode' => 'A variant with stock history cannot change tracking mode or product.']);
        }
        if ($record instanceof ProductVariant) {
            Product::query()->lockForUpdate()->findOrFail($input['product_id']);
            $duplicate = ProductVariant::query()
                ->where('product_id', $input['product_id'])
                ->where('metal_grade_id', $input['metal_grade_id'] ?? null)
                ->where('size', $input['size'] ?? null)
                ->where('label', $input['label'])
                ->when($record->exists, fn ($query) => $query->whereKeyNot($record->getKey()))
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['label' => 'A variant with this label, size and purity already exists for the product.']);
            }
        }
        if ($record instanceof ProductCategory && isset($input['parent_id'])) {
            $parents = ProductCategory::query()->orderBy('id')->lockForUpdate()->pluck('parent_id', 'id');
            $id = (int) $input['parent_id'];
            $seen = [$record->getKey()];
            while ($id) {
                if (in_array($id, $seen, true)) {
                    throw ValidationException::withMessages(['parent_id' => 'Category hierarchy cannot contain a cycle.']);
                }
                $seen[] = $id;
                $id = (int) $parents->get($id);
            }
        }
    }
}
