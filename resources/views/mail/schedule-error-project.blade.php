<div class="check-license-date-expire">
    <div>
        <p style="color:red">A.未安排保養人員、B.離職未交接、C.無填寫實際保養日、D.客戶未評價、E.未上傳照片。</p>    
    </div>
    <table border="1" width="800px" style="border-collapse: collapse;">
        <thead>
            <tr>
                {{-- <th style="border: 1px solid black;padding:10px 2px;">項次</th> --}}
                <th style="border: 1px solid black;padding:10px 2px;">合約號</th>
                <th style="border: 1px solid black;padding:10px 2px;">作番號</th>
                <th style="border: 1px solid black;padding:10px 2px;">區域</th>
                <th style="border: 1px solid black;padding:10px 2px;">客戶名稱</th>
                <th style="border: 1px solid black;padding:10px 2px;">現場地址</th>
                <th style="border: 1px solid black;padding:10px 2px;">保養套餐</th>
                <th style="border: 1px solid black;padding:10px 2px;">預計保養日</th>
                <th style="border: 1px solid black;padding:10px 2px;">實際保養日</th>
                <th style="border: 1px solid black;padding:10px 2px;">保養人員</th>
                <th style="border: 1px solid black;padding:10px 2px;">預期天數</th>
                <th style="border: 1px solid black;padding:10px 2px;">異常原因</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($datas as $key=> $data)
            <tr>
                {{-- <th style="border: 1px solid black;padding:10px 2px;">{{ $data['id'] }}</th> --}}
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['contractno'] }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['facilityno'] }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['facility']['area_name']??'' }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['contract']['company']??'' }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['contract']['address']??'' }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['combono'] }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['duedate'] }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['actualdate'] }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['repairername'] }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['laterday'].'天以上' }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['exception_reason'] }}</th>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>