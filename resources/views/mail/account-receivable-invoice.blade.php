<table>
    <tr>
        <th>項次</th>
        <th>作番號</th>
        <th>應開日期</th>
        <th>已輸入合約應收</th>
        <th>已開票</th>
        <th>合約號</th>
        <th>合約名稱</th>
        <th>經辦</th>
        <th>契約員</th>
        <th>契約員主管</th>
    </tr>
    @foreach($result as $user)
    <tr>
        <td>{{ $user->id }}</td>
        <td>{{ $user->siadBillNo }}</td>
        <td>{{ $user->CU_EstPayDate }}</td>
        <td>{{ round($user->OAmountWithTax, 0) }}</td>
        <td>{{ $user->CurrentState == 2 ? '已開票' : '未開票'  }}</td>
        <td>{{ $user->BizPartnerId }}</td>
        <td>{{ $user->BizPartnerName }}</td>
        <td>{{ $user->PersonName }}</td>
        <td>{{ $user->salesname }}</td>
        <td>{{ $user->managername }}</td>
    </tr>
    @endforeach
</table>
<div class="footer">
    <p>永佳捷科技股份有限公司</p>
    <p>※此信件為系統發出信件，請勿直接回覆。</p>
</div>