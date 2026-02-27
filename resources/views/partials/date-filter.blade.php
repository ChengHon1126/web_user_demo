@if($date)
<div class="datepicker-group">
    <div class="dpicker-select ft14">
        <select class="select arrow" x-model="dateType" @change="changeType($event)">
            <option x-show="dateOnly.includes('year')" value="year">年份</option>
            <option x-show="dateOnly.includes('month')" value="month">月份</option>
            <option x-show="dateOnly.includes('date')" value="date">日期</option>
            <option x-show="dateOnly.includes('dayrange')" value="dayrange">區間</option>
            <option x-show="dateOnly.includes('startdate')" value="startdate">起</option>
            <option x-show="dateOnly.includes('enddate')" value="enddate">迄</option>
            <option x-show="dateOnly.includes('none')" value="none">不限</option>
            <option x-show="dateOnly.includes('over')" value="over">超過</option>
        </select>
    </div>
    @if($dateOption)
    <div class="dpicker-select ft14" x-ref="dateFieldDiv">
        <select class="select arrow" x-model="dateField" @change="changeField($event)">
            @foreach($dateOption as $key => $val)
            <option value="{{ $key }}">{{ $val }}</option>
            @endforeach
        </select>
    </div>
    @endif
    <div class="dpicker-input tooltip tooltip-bottom" data-tip="日期" x-ref="dateTitle">
        <span x-ref="prev_year" x-show="dateType=='year'" @click="prev_year"><i class="fa-solid fa-angle-left"></i></span>
        <span x-ref="prev_month" x-show="dateType=='month'" @click="prev_month"><i class="fa-solid fa-angle-left"></i></span>
        <span x-ref="prev_date" x-show="dateType=='date'" @click="prev_date"><i class="fa-solid fa-angle-left"></i></span>
        <input type="text" class="datepicker" x-ref="datepicker">
        <span x-ref="next_year" x-show="dateType=='year'" @click="next_year"><i class="fa-solid fa-angle-right"></i></span>
        <span x-ref="next_month" x-show="dateType=='month'" @click="next_month"><i class="fa-solid fa-angle-right"></i></span>
        <span x-ref="next_date" x-show="dateType=='date'" @click="next_date"><i class="fa-solid fa-angle-right"></i></span>
        <span x-show="dateType=='over'">天</span>
    </div>
</div>
@endif
