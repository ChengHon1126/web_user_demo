<h3>{{ $subject }}</h3>
<table style="text-align: left">
    <tr>
        <th>合約號</th>
        <td>{{ $result['contractno'] }}</td>
    </tr>
    <tr>
        <th>作番號</th>
        <td>{{ $result['facilityno'] }}</td>
    </tr>
    <tr>
        <th>客戶名稱</th>
        <td>{{ $result['custmer'] }}</td>
    </tr>
    <tr>
        <th>營業/契約人員</th>
        <td>{{ $result['salesname'] }}</td>
    </tr>
    <tr>
        <th>工勘人員</th>
        <td>{{ $result['warehousename'] }}</td>
    </tr>
    <tr>
        <th>預計交期(到工地)</th>
        <td>{{ $result['real_contract_arrival_date'] }}</td>
    </tr>
    <tr>
        <th>調整後 預計交期(到工地)</th>
        <td>{{ $result['new_real_contract_arrival_date'] }}</td>
    </tr>
</table>
<div class="footer">
    <p>永佳捷科技股份有限公司</p>
    <p>※此信件為系統發出信件，請勿直接回覆。</p>
</div>