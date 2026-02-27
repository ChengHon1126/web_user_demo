@props(['field', 'text' => '無權限', 'class' => ''])
<div class="wgp2 group-multi {{ $class }}">
    <input type="text" class="input input-gray !text-[#333]"
        x-model="d.{{ $field }}" disabled />
    <div class="whitespace-nowrap g-rtxt">{{ $text }}</div>
</div>