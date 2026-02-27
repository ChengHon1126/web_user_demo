<div class="deadline-management">
    <table border="1" width="800px" style="border-collapse: collapse;">
        <thead>
            <tr>
                <th style="border: 1px solid black;padding:10px 2px;">項次</th>
                <th style="border: 1px solid black;padding:10px 2px;">合約號</th>
                <th style="border: 1px solid black;padding:10px 2px;">客戶名稱</th>
                <th style="border: 1px solid black;padding:10px 2px;">合約開始日</th>
                <th style="border: 1px solid black;padding:10px 2px;color:#f00">合約結束日</th>
                <th style="border: 1px solid black;padding:10px 2px;">負責部門</th>
                <th style="border: 1px solid black;padding:10px 2px;">負責人</th>
                <th style="border: 1px solid black;padding:10px 2px;">部門主管</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($contracts as $key=>$contract)
                <tr>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $no  }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $contract['contract_no'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $contract['company'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $contract['contract_start_date'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;color:#f00">{{ $contract['contract_end_date'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $contract['contractor']['department']['name'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $contract['contractor']['name'] . '(' . $contract['contractor']['accountid'] . ')'}}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $contract['contractor']['department']['leader_name'] . '(' . $contract['contractor']['department']['leader_id'] . ')'}}</th>
                </tr>
                @php 
                    $no++; 
                @endphp
            @endforeach
        </tbody>
        
    </table>
</div>