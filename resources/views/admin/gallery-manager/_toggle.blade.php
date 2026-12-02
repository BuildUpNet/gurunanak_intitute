{{-- Show / hide on the website in one click. $type = category | sub --}}
<form action="{{ route('admin.gallery-manager.toggle', [$type, $item->id]) }}" method="POST" class="gm-toggle">
    @csrf
    @method('PATCH')
    <button type="submit" @class(['gm-toggle__btn', 'is-on' => $item->is_active])
        title="{{ $item->is_active ? 'Shown on website — click to hide' : 'Hidden — click to show on website' }}">
        <i class="fas {{ $item->is_active ? 'fa-eye' : 'fa-eye-slash' }}"></i>
        {{ $item->is_active ? 'Live' : 'Hidden' }}
    </button>
</form>
