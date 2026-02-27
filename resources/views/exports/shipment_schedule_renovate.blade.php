<table>
    <thead>
        <tr>
            <th>出貨區域</th>
            <th>合約號</th>
            <th>作番號</th>
            <th>汰改種類</th>
            <th>客戶名稱</th>
            <th>規格</th>
            <th>資料入力日</th>
            <th>下單日(普來特富)</th>
            <th>上海投產日</th>
            <th>上海裝櫃日</th>
            <th>海運開船日</th>
            <th>預計到廠日(彰濱廠)</th>
            <th>實際到廠日(彰濱廠)</th>
            <th>預計出貨日(到工地)</th>
            <th>實際出貨日(到工地)</th>
            <th>營業/契約人員</th>
            <th>營業/契約確認</th>
            <th>客戶計劃圖(意匠圖)</th>
            <th>客戶顏色</th>
            <th>設計人員</th>
            <th>設計確認</th>
            <th>工務人員確認</th>
            <th>工地進度</th>
            <th>安裝圖上傳狀態</th>
            <th>vip</th>
            <th>出貨確認單</th>
            <th>排產通知日</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($datas as $item)
        <tr>
            <td>{{ $item->facility_area_name }}</td>
            <td>{{ $item->contractno }}</td>
            <td>{{ $item->facilityno }}</td>
            <td>{{ $item->renovate_type }}</td>
            <td>{{ $item->custom }}</td>
            <td>{{ $item->spec }}</td>
            <td>{{ $item->min_create_at }}</td>
            <td>{{ $item->prattford_order_date }}</td>
            <td>{{ $item->pre_production_date }}</td>
            <td>{{ $item->shipping_date }}</td>
            <td>{{ $item->estimated_departure_date }}</td>
            <td>{{ $item->estimated_shipping_schedule_date }}</td>
            <td>{{ $item->actual_tofactory_date }}</td>
            <td>{{ $item->real_contract_arrival_date }}</td>
            <td>{{ $item->real_arrival_date }}</td>
            <td>{{ $item->salesname }}</td>
            <td>{{ $item->verify_status }}</td>
            <td>{{ $item->customer_planning_verify_at }}</td>
            <td>{{ $item->customer_color_verify_at }}</td>
            <td>{{ $item->desinname }}</td>
            <td>{{ $item->desin_verify_status }}</td>
            <td>{{ $item->warehousename }}</td>
            <td>{{ $item->site_survey_contact_verify_text }}</td>
            <td>{{ $item->plan_diagram_file_at }}</td>
            <td>{{ $item->vip_name }}</td>
            <td>{{ $item->shengguanok_status_file_upload_at }}</td>
            <td>{{ $item->send_time }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
