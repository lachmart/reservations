<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Title;

#[Title('Attach product manual (PDF)')]
class AttachProductManual extends BaseTool
{
    /** PDF guides shipped with the app, offered as `bundled_file`. */
    public const BUNDLED_DIR = 'manuals';

    public function description(): string
    {
        return 'Attach a PDF manual to a product; it is offered for download on the product page. '
            .'Take the PDF either from the guides bundled with the app ("bundled_file", one of: '
            .implode(', ', self::bundledFiles() ?: ['none yet']).') or from a public http(s) URL ("pdf_url"). '
            .'By default replaces the product\'s existing manuals.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()
                ->description('The product to attach the manual to.')
                ->required(),
            'bundled_file' => $schema->string()
                ->description('File name of a PDF bundled with the app (see the tool description).'),
            'pdf_url' => $schema->string()
                ->description('Public http(s) URL of a PDF to download instead.'),
            'title' => $schema->string()
                ->description('Name shown for the download when a product has several manuals.'),
            'replace' => $schema->boolean()
                ->description('Remove the product\'s existing manuals first (default true).'),
            'file_name' => $schema->string()
                ->description('File name the PDF downloads as, e.g. "allen-heath-cq-user-guide" (default "navod-<product>"). '
                    .'Set it when a product has several manuals so each downloads under its own name.'),
        ];
    }

    /** @return list<string> */
    public static function bundledFiles(): array
    {
        $files = glob(resource_path(self::BUNDLED_DIR.'/*.pdf')) ?: [];

        return array_values(array_map('basename', $files));
    }

    /** Download name: the given name (slugged, ".pdf" optional) or "navod-<product>.pdf". */
    public static function fileName(?string $requested, Product $product): string
    {
        $base = Str::slug(preg_replace('/\.pdf$/i', '', (string) $requested));

        return ($base !== '' ? $base : 'navod-'.Str::slug($product->name)).'.pdf';
    }

    protected function run(array $arguments): Response
    {
        $validator = Validator::make($arguments, [
            'product_id' => ['required', 'integer'],
            'bundled_file' => ['nullable', 'string', 'required_without:pdf_url', 'prohibits:pdf_url', 'in:'.implode(',', self::bundledFiles())],
            'pdf_url' => ['nullable', 'url', 'max:2048', 'required_without:bundled_file'],
            'title' => ['nullable', 'string', 'max:255'],
            'replace' => ['nullable', 'boolean'],
            'file_name' => ['nullable', 'string', 'max:150'],
        ]);

        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }

        $product = Product::find($arguments['product_id']);

        if (! $product) {
            return Response::error("No product found with id {$arguments['product_id']}.");
        }

        if (! empty($arguments['bundled_file'])) {
            $contents = file_get_contents(resource_path(self::BUNDLED_DIR.'/'.$arguments['bundled_file']));
        } else {
            $response = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; MarakaRentalBot/1.0)'])
                ->timeout(30)->get($arguments['pdf_url']);

            if (! $response->successful()) {
                return Response::error("Could not download the PDF (HTTP {$response->status()}).");
            }
            $contents = $response->body();
        }

        if (! str_starts_with((string) $contents, '%PDF-')) {
            return Response::error('The file is not a PDF.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'mcppdf_').'.pdf';
        file_put_contents($tmp, $contents);

        if ($arguments['replace'] ?? true) {
            $product->clearMediaCollection('manuals');
        }

        $media = $product->addMedia($tmp)
            ->usingName($arguments['title'] ?? 'Návod k obsluze – '.$product->name)
            ->usingFileName(self::fileName($arguments['file_name'] ?? null, $product))
            ->toMediaCollection('manuals');

        return Response::json([
            'attached' => true,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'media_id' => $media->id,
            'file_name' => $media->file_name,
            'size' => $media->human_readable_size,
            'url' => $media->getUrl(),
            'product_url' => route('products.show', $product),
        ]);
    }
}
