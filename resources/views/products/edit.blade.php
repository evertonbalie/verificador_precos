<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar Produto - Monitor Preços Natura</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900 p-6">
    <div class="max-w-lg mx-auto">
        <h1 class="text-2xl font-bold mb-6">Editar Produto</h1>

        <form action="{{ route('products.update', $product) }}" method="POST" class="bg-white rounded-lg shadow p-6 space-y-4">
            @csrf @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium mb-1">Nome *</label>
                <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required
                    class="w-full border rounded px-3 py-2 @error('name') border-red-500 @enderror">
                @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="url" class="block text-sm font-medium mb-1">URL do Produto *</label>
                <input type="url" name="url" id="url" value="{{ old('url', $product->url) }}" required
                    class="w-full border rounded px-3 py-2 @error('url') border-red-500 @enderror">
                @error('url') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sku" class="block text-sm font-medium mb-1">SKU</label>
                <input type="text" name="sku" id="sku" value="{{ old('sku', $product->sku) }}"
                    class="w-full border rounded px-3 py-2 @error('sku') border-red-500 @enderror">
                @error('sku') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}
                    class="rounded border-gray-300">
                <label for="is_active" class="text-sm font-medium">Ativo</label>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Atualizar</button>
                <a href="{{ route('products.index') }}" class="bg-gray-200 px-4 py-2 rounded hover:bg-gray-300">Cancelar</a>
            </div>
        </form>
    </div>
</body>
</html>
