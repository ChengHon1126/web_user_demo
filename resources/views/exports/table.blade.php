<table>
    <thead>
        <tr>
            @if(!empty($rows) && $rows->count() > 0)
                @foreach(array_keys($rows->first()) as $header)
                    <th style="text-align: center;background-color: #535353; color: white; font-weight: bold;">{{ $header }}</th>
                @endforeach
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $row)
            <tr>
                @foreach($row as $cell)
                    <td style="text-align: center;">{{ $cell }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>