<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $product->name }} - Monitor Preços Natura</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900 p-6">
    <div class="max-w-4xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('products.index') }}" class="text-blue-600 hover:underline">&larr; Voltar</a>
        </div>

        @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">{{ session('error') }}</div>
        @endif

        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-2xl font-bold">{{ $product->name }}</h1>
                    <p class="text-gray-500 mt-1">SKU: {{ $product->sku ?? '-' }}</p>
                    <p class="text-gray-500 mt-1">
                        Status:
                        <span class="{{ $product->is_active ? 'text-green-600' : 'text-red-600' }}">
                            {{ $product->is_active ? 'Ativo' : 'Inativo' }}
                        </span>
                    </p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('products.edit', $product) }}" class="bg-yellow-500 text-white px-3 py-1.5 rounded text-sm hover:bg-yellow-600">Editar</a>
                    <form action="{{ route('products.scrape', $product) }}" method="POST">
                        @csrf
                        <button type="submit" class="bg-green-600 text-white px-3 py-1.5 rounded text-sm hover:bg-green-700">Consultar Preço</button>
                    </form>
                </div>
            </div>

            <div class="mt-2">
                <a href="{{ $product->url }}" target="_blank" class="text-blue-600 hover:underline text-sm break-all">
                    {{ $product->url }}
                </a>
            </div>
        </div>

        <h2 class="text-xl font-semibold mb-4">Histórico de Preços</h2>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="text-left px-4 py-3">Data</th>
                        <th class="text-left px-4 py-3">Preço Regular</th>
                        <th class="text-left px-4 py-3">Preço Promocional</th>
                        <th class="text-left px-4 py-3">Desconto</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($product->priceHistories->sortByDesc('created_at') as $history)
                        <tr class="border-t hover:bg-gray-50">
                            <td class="px-4 py-3">{{ $history->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">R$ {{ number_format($history->regular_price, 2, ',', '.') }}</td>
                            <td class="px-4 py-3 font-semibold">R$ {{ number_format($history->sale_price, 2, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <span class="text-green-600">{{ $history->discount_percentage }}%</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Nenhum preço registrado ainda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
