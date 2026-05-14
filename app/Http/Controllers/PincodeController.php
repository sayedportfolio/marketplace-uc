<?php

namespace App\Http\Controllers;

use App\DataTables\PincodeDataTable;
use App\Exports\PincodeCoverageExport;
use App\Models\Pincode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Flash;

class PincodeController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Display a listing of the Pincode.
     *
     * @param PincodeDataTable $pincodeDataTable
     * @return Response
     */
    public function index(PincodeDataTable $pincodeDataTable)
    {
        return $pincodeDataTable->render('pincodes.index');
    }

    /**
     * Show the form for creating a new Pincode.
     *
     * @return Response
     */
    public function create()
    {
        return view('pincodes.create');
    }

    /**
     * Store a newly created Pincode in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'pincode' => 'required|string|max:10|unique:pincodes,pincode',
            'area_name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'district' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $pincode = Pincode::create($request->all());

        Flash::success('Pincode saved successfully.');

        return redirect(route('pincodes.index'));
    }

    /**
     * Display the specified Pincode.
     *
     * @param int $id
     * @return Response
     */
    public function show($id)
    {
        $pincode = Pincode::findOrFail($id);

        return view('pincodes.show')->with('pincode', $pincode);
    }

    /**
     * Show the form for editing the specified Pincode.
     *
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
        $pincode = Pincode::findOrFail($id);

        return view('pincodes.edit')->with('pincode', $pincode);
    }

    /**
     * Update the specified Pincode in storage.
     *
     * @param int $id
     * @param Request $request
     * @return Response
     */
    public function update($id, Request $request)
    {
        $pincode = Pincode::findOrFail($id);

        $request->validate([
            'pincode' => 'required|string|max:10|unique:pincodes,pincode,' . $id,
            'area_name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'district' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $pincode->update($request->all());

        Flash::success('Pincode updated successfully.');

        return redirect(route('pincodes.index'));
    }

    /**
     * Remove the specified Pincode from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        $pincode = Pincode::findOrFail($id);

        // Check if pincode has associated providers
        if ($pincode->providers()->count() > 0) {
            Flash::error('Cannot delete pincode that has associated providers.');
            return redirect(route('pincodes.index'));
        }

        $pincode->delete();

        Flash::success('Pincode deleted successfully.');

        return redirect(route('pincodes.index'));
    }

    /**
     * Toggle the active status of the specified Pincode.
     *
     * @param int $id
     * @return Response
     */
    public function toggleStatus($id)
    {
        $pincode = Pincode::findOrFail($id);
        $pincode->is_active = !$pincode->is_active;
        $pincode->save();

        $status = $pincode->is_active ? 'activated' : 'deactivated';
        Flash::success("Pincode {$status} successfully.");

        return redirect(route('pincodes.index'));
    }

    /**
     * Show the CSV import form.
     *
     * @return Response
     */
    public function importForm()
    {
        return view('pincodes.import');
    }

    /**
     * Import pincodes from CSV file.
     *
     * @param Request $request
     * @return Response
     */
    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240', // Max 10MB
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();
        
        $csv = array_map('str_getcsv', file($path));
        $header = array_shift($csv); // Remove header row
        
        $successCount = 0;
        $failureCount = 0;
        $errors = [];

        foreach ($csv as $index => $row) {
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            // Validate row has all required columns
            if (count($row) < 5) {
                $failureCount++;
                $errors[] = "Row " . ($index + 2) . ": Missing required columns";
                continue;
            }

            try {
                Pincode::create([
                    'pincode' => trim($row[0]),
                    'area_name' => trim($row[1]),
                    'city' => trim($row[2]),
                    'district' => trim($row[3]),
                    'state' => trim($row[4]),
                    'is_active' => true,
                ]);
                $successCount++;
            } catch (\Exception $e) {
                $failureCount++;
                $errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
            }
        }

        // Return to import form with results
        return view('pincodes.import')->with([
            'importResults' => [
                'success' => $successCount,
                'failure' => $failureCount,
                'errors' => $errors,
                'total' => $successCount + $failureCount,
            ]
        ]);
    }

    /**
     * Download sample CSV file.
     *
     * @return Response
     */
    public function downloadSample()
    {
        $csv = "pincode,area_name,city,district,state\n";
        $csv .= "1010,Auckland Central,Auckland,Auckland,Auckland\n";
        $csv .= "2000,Wellington Central,Wellington,Wellington,Wellington\n";
        $csv .= "8011,Christchurch Central,Christchurch,Canterbury,Canterbury\n";

        $filename = 'pincode_sample_' . date('Y-m-d') . '.csv';

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Display the coverage report.
     *
     * @return Response
     */
    public function coverageReport()
    {
        $totalPincodes = Pincode::count();
        $pincodesWithProviders = Pincode::has('providers')->count();
        $pincodesWithoutProviders = Pincode::doesntHave('providers')->get();

        return view('pincodes.coverage_report', compact(
            'totalPincodes',
            'pincodesWithProviders',
            'pincodesWithoutProviders'
        ));
    }

    /**
     * Export coverage report to Excel.
     *
     * @param Request $request
     * @return Response
     */
    public function exportExcel(Request $request)
    {
        $includeWithProviders = $request->get('include_with_providers', true);
        $includeWithoutProviders = $request->get('include_without_providers', true);

        $filename = 'pincode_coverage_report_' . date('Y-m-d_His') . '.xlsx';

        return Excel::download(
            new PincodeCoverageExport($includeWithProviders, $includeWithoutProviders),
            $filename
        );
    }

    /**
     * Export coverage report to PDF.
     *
     * @return Response
     */
    public function exportPdf()
    {
        $totalPincodes = Pincode::count();
        $pincodesWithProviders = Pincode::has('providers')->count();
        $pincodesWithoutProviders = Pincode::doesntHave('providers')->get();
        $allPincodes = Pincode::withCount('providers')->get();

        $pdf = Pdf::loadView('pincodes.coverage_report_pdf', compact(
            'totalPincodes',
            'pincodesWithProviders',
            'pincodesWithoutProviders',
            'allPincodes'
        ));

        $filename = 'pincode_coverage_report_' . date('Y-m-d_His') . '.pdf';

        return $pdf->download($filename);
    }
}
