<?php

namespace App\Models;

use App\Support\Currency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tuition extends Model
{
    use HasFactory;

    public const STATUS_PAID = 'paid';
    public const STATUS_UNPAID = 'unpaid';

    public const PAYMENT_METHODS = [
        'cash' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
    ];

    public const MONTHS_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    protected $fillable = [
        'invoice_number',
        'student_id',
        'program_id',
        'billing_month',
        'billing_year',
        'amount',
        'due_date',
        'paid_at',
        'payment_method',
        'status',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'billing_month' => 'integer',
            'billing_year' => 'integer',
            'amount' => 'integer',
            'due_date' => 'date',
            'paid_at' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public static function months(): array
    {
        $localized = [];
        foreach (array_keys(self::MONTHS_ID) as $num) {
            $localized[$num] = __('app.month_' . $num);
        }

        return $localized;
    }

    public static function paymentMethods(): array
    {
        return [
            'cash' => __('app.payment_method_cash'),
            'transfer' => __('app.payment_method_transfer'),
            'qris' => __('app.payment_method_qris'),
        ];
    }

    public function periodLabel(): string
    {
        $month = static::months()[$this->billing_month] ?? (string) $this->billing_month;

        return "{$month} {$this->billing_year}";
    }

    public function formattedAmount(): string
    {
        return Currency::format($this->amount);
    }

    public function paymentMethodLabel(): string
    {
        return static::paymentMethods()[$this->payment_method] ?? '-';
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_UNPAID && $this->due_date->isPast();
    }

    public static function generateInvoiceNumber(int $year, int $month): string
    {
        $ym = $year . str_pad((string) $month, 2, '0', STR_PAD_LEFT);
        $prefix = "INV-{$ym}-";
        $latest = static::where('invoice_number', 'like', "{$prefix}%")
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $nextNumber = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
