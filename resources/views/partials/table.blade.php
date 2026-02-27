<x-app-layout :title="$title??''">
    <div class="index">
        <x-toolbar :title="$stitle??$title" :manual="$manual??''" :subtitle="$subtitle??''" :type="$type??''" :filter="$filter??''" :date="$date??''" :dateOption="$dateOption??false" :dataType="$dataType??false" :search="$search??true" :switch="$switch??''" :create="$create??''" :align="$align??''" >
            @if(isset($toolbars) && $toolbars)
                @include($toolbars)
            @endif
        </x-toolbar>
        <x-table :border="$border??false" :fixhead="$fixhead??true" :strip="$strip??true" :hasfoot="$hasfoot??false" :ht2="$ht2??false" :lev2="$lev2??false" :nsort="$nsort??true"/>
        @if(isset($filter) && in_array('advance',$filter))
        <x-filter>
            @if(isset($advance) && $advance)
                @include($advance)
            @endif
        </x-filter>
        @endif
    </div>
</x-app-layout>
<script>
    @if(isset($data))
    window.$data = @json($data);
    @endif
</script>
@vite('resources/js/'.$main.'/'.$sub.'.js')
