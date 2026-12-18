<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gastos</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{ public_path('css/bootstrap-4.0.0.min.css') }}">
</head>
<body>
    <div class="page_break mt-4">
        <img style="width: 160px;display: block;margin: 0 auto;" src="{{ public_path('img/imax-logo1.png') }}" alt="">
        
        <div class="row">
            <div class="col-md-10">
                <h6>Reporte del periodo ({{ $start_date }} al {{ $end_date }})</h6>
                @foreach ($groupedExpenses as $key => $expenses)
                    <h4>{{$key}}</h4>
                    <table class="table table-bordered">
                        <caption>Lista de gastos</caption>
                        <thead>
                        <tr>
                            <th scope="col">Gasto</th>
                            <th scope="col">Monto</th>
                            <th scope="col">Fecha</th>
                        </tr>
                        </thead>
                        <tbody>
                            @foreach ($expenses as $expense)
                            <tr>
                                <th scope="row">
                                    @if($expense->typeExpense->key_name == 'comisiones')
                                        {{ $expense->typeExpense->name }} ({{ $expense->person_name }})
                                    @else
                                        {{ $expense->typeExpense->name }}
                                    @endif
                                </th>
                                <td>
                                    ${{ number_format($expense->amount, 2, ".") }}
                                </td>
                                <td>
                                {{ \Carbon\Carbon::parse($expense->date)->format('d/m/Y') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td>Total</td>
                                <th>${{ number_format($expenses->sum('amount'), 2, ".") }}</th>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                @endforeach
            </div>
        </div>
    </div>
</body>
</html>