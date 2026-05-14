<!DOCTYPE html>
<html lang="en">

<head>
    <title>Print Table</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.5/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            margin: 20px;
            font-family: Arial, sans-serif;
        }

        .print-toolbar {
            margin-bottom: 16px;
            display: flex;
            gap: 8px;
        }

        @media print {
            .print-toolbar {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="print-toolbar">
        <button onclick="window.close()" class="btn btn-default btn-sm">
            <span class="glyphicon glyphicon-arrow-left"></span> Back
        </button>
        <button onclick="window.print()" class="btn btn-primary btn-sm">
            <span class="glyphicon glyphicon-print"></span> Print
        </button>
    </div>
    <table class="table table-bordered table-condensed table-striped">
        @foreach ($data as $row)
            @if ($loop->first)
                <tr>
                    @foreach ($row as $key => $value)
                        <th>{!! $key !!}</th>
                    @endforeach
                </tr>
            @endif
            <tr>
                @foreach ($row as $key => $value)
                    @if (is_string($value) || is_numeric($value))
                        <td>{!! $value !!}</td>
                    @else
                        <td></td>
                    @endif
                @endforeach
            </tr>
        @endforeach
    </table>
</body>

</html>
