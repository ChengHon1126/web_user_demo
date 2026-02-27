@if(Route::is('equipment.index'))
    <button type="button" class="btn btn-primary btn-sm rounded-full" onclick="window.location.href='{{ route('types.index') }}'">設備類別清單</button>
    <button type="button" class="btn btn-primary btn-sm rounded-full" onclick="window.location.href='{{ route('software.index') }}'">軟體清單</button>
@elseif(Route::is('software.index'))
    <button type="button" class="btn btn-primary btn-sm rounded-full" onclick="window.location.href='{{ route('software.types.index') }}'">軟體類別清單</button>
@elseif(Route::is('software.types.index'))
    <button type="button" class="btn btn-primary btn-sm rounded-full" onclick="window.location.href='{{ route('software.index') }}'"><i class="fa-solid fa-arrow-turn-up rotate-270"></i>軟體清單</button>
@endif
@if(!Route::is('equipment.index'))
    <button type="button" class="btn btn-primary btn-sm rounded-full" onclick="window.location.href='{{ route('equipment.index') }}'"><i class="fa-solid fa-arrow-turn-up rotate-270"></i>設備清單</button>
@endif
