@if(in_array('excel', $filter))
    <div class="cursor-pointer tooltip tooltip-bottom hblue" data-tip="下載Excel" @click="downloadExcel()">
        <i class="fa-solid fa-download"></i>
    </div>
@endif