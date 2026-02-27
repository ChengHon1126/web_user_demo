<div class="check-license-date-expire">
    <h2>{{ $subject }}</h2>




    <table border="1" width="1440px" style="border-collapse: collapse;">
        <thead>
            <tr>
                <td style="width:50px;"> 項次 </td>
                <td style="width:120px;"> 部門 </td>
                <td style="width:120px;"> 主管 </td>
                <td style="width:120px;"> 職位 </td>
                <td style="width:120px;"> 人員編號 </td>
                <td style="width:120px;"> 姓名 </td>
                <td style="width:80px;background-color:#f5f5f5;"> 應出勤時數 </td>
                <td style="width:80px;background-color:#f5f5f5;"> 加班時數 </td>
                <td style="width:80px;background-color:#f5f5f5;"> 休假時數 </td>
                <td style="width:80px;background-color:#f5f5f5;"> 出勤總時數 </td>
                <td style="width:80px;background-color:#CECECE;"> 當日安裝時數 </td>
                <td style="width:80px;background-color:#CECECE;"> 當日試車時數 </td>
                <td style="width:80px;background-color:#CECECE;"> 當日專案時數 </td>
                <td style="width:80px;background-color:#CECECE;"> 當日申報時數 </td>
                <td style="width:80px;background-color:#CECECE;"> 未填寫日期 </td>
                <td style="width:180px;"> 異常訊息 </td>
                <td style="width:120px;"> 日報連結 </td>
            </tr>
        </thead>
        <tbody>
            @php
            $i = 1;
            @endphp

            @foreach ($data as $data)
            @foreach ($data as $key=>$item)
            <tr>
                <td>{{ $i++ }}</td>
                <td>{{ $item['department'] }}</td>
                <td>{{ $item['manager_id'].$item['manager_name'] }}</td>
                <td>{{ $item['post_name'] }}</td>
                <td>{{ $item['fd_no'] }}</td>
                <td>{{ $item['fd_name'] }}</td>
                <td>{{ $item['normal_hours_of_work'] }}</td>
                <td>{{ $item['earnOvertimeHours'] }}</td>
                <td>{{ $item['obtainLeaveOfAbsence'] }}</td>
                <td>{{ $item['real_hours'] }}</td>
                <td>{{ $item['real_install_hours'] }}</td>
                <td>{{ $item['real_tryrun_hours'] }}</td>
                <td>{{ $item['real_project_hours'] }}</td>
                <td>{{ $item['real_report_hours'] }}</td>
                <td>{{ $item['this_date'] }}</td>
                <td>{{ $item['message'] }}</td>
                <td>
                    @php
                    $report_data_arr = json_decode($item['report_datas'], true);
                    foreach($report_data_arr as $report_data){
                    $url = "https://bpm.masada.com.tw/km/review/km_review_main/kmReviewMain.do?method=view&fdId=".$report_data['fd_id'];
                    $encodedString = urlencode($url);
                    @endphp
                    <a href="{{ $url }}">{{ $report_data['report_type'] }}</a><br />
                    @php
                    }
                    @endphp
                </td>
            </tr>
            @endforeach
            @endforeach
        </tbody>

    </table>


    <p>如有任何問題請聯繫資訊人員。</p>
    <p>此信件為系統發出信件，請勿直接回覆，感謝您的配合!</p>
</div>