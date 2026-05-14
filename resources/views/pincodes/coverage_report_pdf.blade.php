<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Pincode Coverage Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }

        .header p {
            margin: 5px 0 0 0;
            color: #666;
        }

        .summary {
            margin-bottom: 30px;
            display: table;
            width: 100%;
        }

        .summary-item {
            display: table-cell;
            width: 33.33%;
            padding: 15px;
            text-align: center;
            border: 1px solid #ddd;
        }

        .summary-item h3 {
            margin: 0 0 10px 0;
            font-size: 14px;
            color: #666;
        }

        .summary-item .number {
            font-size: 28px;
            font-weight: bold;
            color: #333;
        }

        .summary-item .percentage {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }

        .summary-item.info {
            border-top: 3px solid #17a2b8;
        }

        .summary-item.success {
            border-top: 3px solid #28a745;
        }

        .summary-item.warning {
            border-top: 3px solid #ffc107;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table thead {
            background-color: #f8f9fa;
        }

        table th {
            padding: 10px;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
            font-weight: bold;
            font-size: 11px;
        }

        table td {
            padding: 8px 10px;
            border-bottom: 1px solid #dee2e6;
            font-size: 10px;
        }

        table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
        }

        .badge-secondary {
            background-color: #6c757d;
            color: white;
        }

        .badge-warning {
            background-color: #ffc107;
            color: #333;
        }

        .section-title {
            margin-top: 30px;
            margin-bottom: 15px;
            font-size: 16px;
            font-weight: bold;
            color: #333;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 5px;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>Pincode Coverage Report</h1>
        <p>Generated on {{ date('F d, Y \a\t H:i:s') }}</p>
    </div>

    <div class="summary">
        <div class="summary-item info">
            <h3>Total Pincodes</h3>
            <div class="number">{{ $totalPincodes }}</div>
        </div>
        <div class="summary-item success">
            <h3>With Providers</h3>
            <div class="number">{{ $pincodesWithProviders }}</div>
            <div class="percentage">
                {{ $totalPincodes > 0 ? round(($pincodesWithProviders / $totalPincodes) * 100, 1) : 0 }}% Coverage
            </div>
        </div>
        <div class="summary-item warning">
            <h3>Without Providers</h3>
            <div class="number">{{ $pincodesWithoutProviders->count() }}</div>
            <div class="percentage">
                {{ $totalPincodes > 0 ? round(($pincodesWithoutProviders->count() / $totalPincodes) * 100, 1) : 0 }}%
                Uncovered
            </div>
        </div>
    </div>

    @if ($pincodesWithoutProviders->count() > 0)
        <div class="section-title">Pincodes Without Providers</div>
        <table>
            <thead>
                <tr>
                    <th>Pincode</th>
                    <th>Area Name</th>
                    <th>City</th>
                    <th>District</th>
                    <th>State</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pincodesWithoutProviders as $pincode)
                    <tr>
                        <td>{{ $pincode->pincode }}</td>
                        <td>{{ $pincode->area_name }}</td>
                        <td>{{ $pincode->city }}</td>
                        <td>{{ $pincode->district }}</td>
                        <td>{{ $pincode->state }}</td>
                        <td>
                            @if ($pincode->is_active)
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-secondary">Inactive</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">All Pincodes Summary</div>
    <table>
        <thead>
            <tr>
                <th>Pincode</th>
                <th>Area Name</th>
                <th>City</th>
                <th>District</th>
                <th>State</th>
                <th>Status</th>
                <th>Providers</th>
                <th>Coverage</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($allPincodes as $pincode)
                <tr>
                    <td>{{ $pincode->pincode }}</td>
                    <td>{{ $pincode->area_name }}</td>
                    <td>{{ $pincode->city }}</td>
                    <td>{{ $pincode->district }}</td>
                    <td>{{ $pincode->state }}</td>
                    <td>
                        @if ($pincode->is_active)
                            <span class="badge badge-success">Active</span>
                        @else
                            <span class="badge badge-secondary">Inactive</span>
                        @endif
                    </td>
                    <td>{{ $pincode->providers_count }}</td>
                    <td>
                        @if ($pincode->providers_count > 0)
                            <span class="badge badge-success">Covered</span>
                        @else
                            <span class="badge badge-warning">Not Covered</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>HandyKea Marketplace - Pincode Coverage Report</p>
    </div>
</body>

</html>
