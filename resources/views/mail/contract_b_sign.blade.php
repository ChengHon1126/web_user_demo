<!-- filepath: c:\Users\LO_2342\Desktop\scm\resources\views\mail\contract_b_sign.blade.php -->

<div class="contract-b-sign">
    <h1>合約到期未簽回通知</h1>

    <h2>合約到期未簽回</h2>
    @if($isSignBack->isNotEmpty())
        <table border="1" width="900px" style="border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="border: 1px solid black;padding:10px 2px;">項次</th>
                    <th style="border: 1px solid black;padding:10px 2px;">合約編號</th>
                    <th style="border: 1px solid black;padding:10px 2px;">作番號</th>
                    <th style="border: 1px solid black;padding:10px 2px;">合約到期日</th>
                    <th style="border: 1px solid black;padding:10px 2px;">業務人員</th>
                    <th style="border: 1px solid black;padding:10px 2px;">新業務人員</th>
                </tr>
            </thead>
            <tbody>
                @foreach($isSignBack as $contract)
                <tr>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $loop->iteration }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->contract_no }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->facilityno }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->contract_end_date }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->salesperson ?? '-' }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->new_salesperson ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>無合約到期未簽回</p>
    @endif

    <h2>價格審查</h2>
    @if($isPricereviewCheck->isNotEmpty())
        <table border="1" width="900px" style="border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="border: 1px solid black;padding:10px 2px;">項次</th>
                    <th style="border: 1px solid black;padding:10px 2px;">合約編號</th>
                    <th style="border: 1px solid black;padding:10px 2px;">作番號</th>
                    <th style="border: 1px solid black;padding:10px 2px;">合約到期日</th>
                    <th style="border: 1px solid black;padding:10px 2px;">業務人員</th>
                </tr>
            </thead>
            <tbody>
                @foreach($isPricereviewCheck as $contract)
                <tr>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $loop->iteration }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->contract_no }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->facilityno }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->contract_end_date }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->salesperson ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>無價格審查合約</p>
    @endif

    <h2>變更業務</h2>
    @if($isChangeSales->isNotEmpty())
        <table border="1" width="900px" style="border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="border: 1px solid black;padding:10px 2px;">項次</th>
                    <th style="border: 1px solid black;padding:10px 2px;">合約編號</th>
                    <th style="border: 1px solid black;padding:10px 2px;">作番號</th>
                    <th style="border: 1px solid black;padding:10px 2px;">合約到期日</th>
                    <th style="border: 1px solid black;padding:10px 2px;">原業務人員</th>
                    <th style="border: 1px solid black;padding:10px 2px;">新業務人員</th>
                </tr>
            </thead>
            <tbody>
                @foreach($isChangeSales as $contract)
                <tr>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $loop->iteration }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->contract_no }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->facilityno }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->contract_end_date }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->old_contractor->name ?? '-' }}</td>
                    <td style="border: 1px solid black;padding:10px 2px;">{{ $contract->new_contractor->name ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>無變更業務合約</p>
    @endif
</div>