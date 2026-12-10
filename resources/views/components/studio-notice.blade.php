@props(['message' => null, 'type' => 'success'])
@if ($message)
    <div {{ $attributes->class([
        'col-span-full rounded-lg border px-4 py-2 text-sm',
        'border-green-200 bg-green-50 text-green-800' => $type === 'success',
        'border-red-200 bg-red-50 text-red-800' => $type === 'error',
    ]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">{{ $message }}</div>
@endif
