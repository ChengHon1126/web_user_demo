<div class="deadline-management">
    <table border="1" width="500px" style="border-collapse: collapse;">
        <thead>
            <tr>
                <th style="border: 1px solid black;padding:10px 2px;">項次</th>
                <th style="border: 1px solid black;padding:10px 2px;">部門代號</th>
                <th style="border: 1px solid black;padding:10px 2px;">部門</th>
                <th style="border: 1px solid black;padding:10px 2px;">人員</th>
                <th style="border: 1px solid black;padding:10px 2px;">該人員直屬主管</th>
                <th style="border: 1px solid black;padding:10px 2px;">待簽逾期處理筆數</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($notices as $key=>$notice)
                <tr>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $no }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $notice['depart_no'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $notice['depart'] }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $notice['name'] . '(' . $key . ')' }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">{{ $notice['manager_name'] . '(' . $notice['manager_id'] . ')' }}</th>
                    <th style="border: 1px solid black;padding:10px 2px;">
                    @php 
                        $encodedString = urlencode("sign/list.php?signer=$key");
                        $no++; 
                    @endphp
                        <a href="https://www.masada.com.tw/wms/login.php?redirect={{$encodedString}}">{{ $notice['number'] }}</a>
                    </th>
                </tr>
                
            @endforeach
        </tbody>
        
    </table>
    <p>此信件為系統發出信件，請勿直接回覆，感謝您的配合!</p>
</div>