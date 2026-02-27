<script>
    window.auth = {
        user: @json(auth()->user()),
        roles: @json(auth()->check() ? auth()->user()->getRoleNames() : []),
        permissions: @json(auth()->check() ? auth()->user()->getAllPermissions()->pluck('name') : []),
        isSuperAdmin: {{ auth()->check() && auth()->user()->hasRole('超級管理員') ? 'true' : 'false' }},
    };
    window.area = @json(App\Enums\Area::toArray());
    window.areaShort = @json(App\Enums\Area::toArrayShort());
    window.isImpersonated =  {{ session()->has('ImpersonatedUser') ? 'true' : 'false' }};
    //console.log(window.auth);
</script>