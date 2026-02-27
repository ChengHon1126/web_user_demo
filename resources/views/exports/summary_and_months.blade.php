<table>
    <thead>
        <tr>
            <th colspan="{{ count($months) + 1 }}">各月份預定出貨台數</th>
        </tr>
        <tr>
            <th>區域</th>
            @foreach ($months as $month)
                <th>{{ $month }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($summaryData['areas'] as $area)
            <tr>
                <td>{{ $area }}</td>
                @foreach ($months as $month)
                    <td>
                        {{ $summaryData['real_contract_arrival_date_count'][$month][$area] ?? 0 }}
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead>
        <tr>
            <th colspan="{{ count($months) + 1 }}">各月份預定出貨中計畫圖未確認台數</th>
        </tr>
        <tr>
            <th>區域</th>
            @foreach ($months as $month)
                <th>{{ $month }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($summaryData['areas'] as $area)
            <tr>
                <td>{{ $area }}</td>
                @foreach ($months as $month)
                    <td>
                        {{ $summaryData['un_customer_planning_verify_count'][$month][$area] ?? 0 }}
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead>
        <tr>
            <th colspan="{{ count($months) + 1 }}">各月份預定出貨中客戶顏色未確認台數</th>
        </tr>
        <tr>
            <th>區域</th>
            @foreach ($months as $month)
                <th>{{ $month }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($summaryData['areas'] as $area)
            <tr>
                <td>{{ $area }}</td>
                @foreach ($months as $month)
                    <td>
                        {{ $summaryData['un_customer_color_verify_count'][$month][$area] ?? 0 }}
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead>
        <tr>
            <th colspan="{{ count($months) + 1 }}">各月份預定出貨中未下單普來特富台數</th>
        </tr>
        <tr>
            <th>區域</th>
            @foreach ($months as $month)
                <th>{{ $month }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($summaryData['areas'] as $area)
            <tr>
                <td>{{ $area }}</td>
                @foreach ($months as $month)
                    <td>
                        {{ $summaryData['un_prattford_order_date_count'][$month][$area] ?? 0 }}
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<table>
    <thead>
        <tr>
            <th colspan="{{ count($months) + 1 }}">各月份預定出貨中未發出貨確認單台數</th>
        </tr>
        <tr>
            <th>區域</th>
            @foreach ($months as $month)
                <th>{{ $month }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($summaryData['areas'] as $area)
            <tr>
                <td>{{ $area }}</td>
                @foreach ($months as $month)
                    <td>
                        {{ $summaryData['un_actual_tofactory_date_count'][$month][$area] ?? 0 }}
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>