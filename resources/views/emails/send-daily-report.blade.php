<div class="check-license-date-expire">
    <table border="1" width="800px" style="border-collapse: collapse;">
        <thead>
            <tr>
                {{-- <th style="border: 1px solid black;padding:10px 2px;">項次</th> --}}
                <th style="border: 1px solid black;padding:10px 2px;">項次</th>
                <th style="border: 1px solid black;padding:10px 2px;">人員工號</th>
                <th style="border: 1px solid black;padding:10px 2px;">姓名</th>
                <th style="border: 1px solid black;padding:10px 2px;">備註</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($datas as $key=> $data)
            <tr>
                {{-- <th style="border: 1px solid black;padding:10px 2px;">{{ $data['id'] }}</th> --}}
                <th style="border: 1px solid black;padding:10px 2px;">{{$loop->iteration}}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['PersonId'] }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['com_group_person']['PersonName'] }}</th>
                <th style="border: 1px solid black;padding:10px 2px;">{{ $data['leaveStats']['TypeName'] ?? '-' }}</th>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>