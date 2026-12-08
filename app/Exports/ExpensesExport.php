<?php

namespace App\Exports;

use App\Models\Expense;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ExpensesExport implements FromCollection, WithHeadings, WithMapping
{
    protected $userId;
    protected $startDate;
    protected $endDate;
    protected $category;

    public function __construct(int $userId, $startDate, $endDate, $category)
    {
        $this->userId = $userId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->category = $category;
    }

    public function collection()
    {
        $query = Expense::where('user_id', $this->userId)->whereBetween('date', [
            $this->startDate,
            $this->endDate
        ]);

        if (!empty($this->category) && $this->category !== 'all') {
            $query->where('category', $this->category);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return ['Name', 'Amount', 'Date', 'Category', 'Notes','Created On'];
    }

    public function map($row): array
    {
        return [
            $row->name,
            number_format($row->amount, 2),
            $row->date->format('D, jS M Y'),
            $row->category->value,
            $row->notes,
            Carbon::parse($row->created_at)->format('D, jS M Y h:i A'),
        ];
    }
}
