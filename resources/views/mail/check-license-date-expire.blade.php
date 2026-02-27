<div class="check-license-date-expire">
    <table border="1" width="800px" style="border-collapse: collapse;">
        <thead>
            <tr>
                <th style="border: 1px solid black;padding:10px 2px;">項次</th>
                <th style="border: 1px solid black;padding:10px 2px;">作番號</th>
                <th style="border: 1px solid black;padding:10px 2px;">合約號</th>
                <th style="border: 1px solid black;padding:10px 2px;">客戶名稱</th>
                <th style="border: 1px solid black;padding:10px 2px;">現場地址</th>
                <th style="border: 1px solid black;padding:10px 2px;">保養人員</th>
                <th style="border: 1px solid black;padding:10px 2px;">許可證到期日</th>
                <th style="border: 1px solid black;padding:10px 2px;">竣工檢查年度</th>
                <th style="border: 1px solid black;padding:10px 2px;">竣工檢查年度15年以上</th>
                <th style="border: 1px solid black;padding:10px 2px;">保養組長</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $key=>$item)
                <tr>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $no }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $item['facilityno'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $item['contractno'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $item['company'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $item['address'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $item['reparyername'] . '(' . $item['reparyerid'] . ')' }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $item['licensedate'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;"><span @if(!$item['completion_year']) style='color:#f00' @endif>{{ $item['completion_year'] ? $item['completion_year']-1911 : '未填寫' }}</span></th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $item['is15yearup'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $item['leader_name'] . '(' . $item['leader'] . ')' }}</th>
                    @php 
                        $encodedString = urlencode("sign/list.php?signer=$key");
                        $no++; 
                    @endphp
                </tr>
                
            @endforeach
        </tbody>
        
    </table>
    <p>如有任何問題請聯繫資訊人員。</p>
    <p>此信件為系統發出信件，請勿直接回覆，感謝您的配合!</p>
</div>