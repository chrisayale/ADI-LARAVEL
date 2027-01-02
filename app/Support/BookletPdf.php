<?php

namespace App\Support;

use App\Models\LoanApplication;
use App\Models\LoanBooklet;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The repayment booklet of a loan, in A5. "a5": one page after the other. "book": two pages side by
 * side on A4, in the order that makes a book once the sheets are printed on both sides and folded.
 */
class BookletPdf
{
    public const FORMATS = ['a5', 'book'];

    /** Lines of the repayment table on one page, and the fewest lines left for what was not planned. */
    private const ROWS = 19;

    private const EXTRA = 5;

    public function __construct(private LoanBooklet $booklet, private ?Carbon $paidOut = null) {}

    public function make(string $format): \Barryvdh\DomPDF\PDF
    {
        $pages = $this->pages();
        $book = $format === 'book';
        if ($book) {
            // A sheet holds four pages: blank ones are added before the back cover
            while (count($pages) % 4) {
                array_splice($pages, -1, 0, [['kind' => 'notes']]);
            }
        }
        $pages = array_map(fn (array $page, int $index) => $page + ['number' => $index + 1], $pages, array_keys($pages));

        return self::draw('booklets.pdf', $this->data() + ['sheets' => $book ? self::impose($pages) : array_map(fn (array $page) => [$page], $pages), 'book' => $book, 'count' => count($pages)])
            ->setPaper($book ? 'a4' : 'a5', $book ? 'landscape' : 'portrait');
    }

    /** A document with the fonts of the site. */
    public static function draw(string $view, array $data): \Barryvdh\DomPDF\PDF
    {
        // Where the fonts are prepared; it is rebuilt when it is missing
        $fonts = storage_path('framework/cache/pdf-fonts');
        is_dir($fonts) || @mkdir($fonts, 0775, true);

        return Pdf::setOption(['fontDir' => $fonts, 'fontCache' => $fonts, 'chroot' => base_path(), 'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isFontSubsettingEnabled' => true, 'dpi' => 96])
            ->loadView($view, $data);
    }

    public function name(string $format): string
    {
        return 'carnet-' . $this->booklet->loanApplication->application_number . ($format === 'book' ? '-livret-a4' : '-a5') . '.pdf';
    }

    /** @return array<int, array{0: array, 1: array}> the two pages of each side of the sheets, outer sheet first */
    public static function impose(array $pages): array
    {
        $last = count($pages) - 1;
        $sides = [];
        for ($i = 0; $i < count($pages) / 4; $i++) {
            $sides[] = [$pages[$last - 2 * $i], $pages[2 * $i]];
            $sides[] = [$pages[2 * $i + 1], $pages[$last - 2 * $i - 1]];
        }

        return $sides;
    }

    /** @return array<int, array> */
    public function pages(): array
    {
        $tables = $this->rows()->chunk(self::ROWS)->map(fn (Collection $rows) => ['kind' => 'schedule', 'rows' => $rows->values(), 'extra' => 0])->values()->all();
        $room = $tables ? self::ROWS - count(end($tables)['rows']) - 1 : 0;
        if ($room >= self::EXTRA) {
            $tables[count($tables) - 1]['extra'] = $room;
        } else {
            $tables[] = ['kind' => 'schedule', 'rows' => collect(), 'extra' => self::ROWS - 1];
        }

        return [['kind' => 'cover'], ['kind' => 'identity'], ['kind' => 'contract'], ...$tables, ['kind' => 'score'], ['kind' => 'decision'], ['kind' => 'back']];
    }

    /** The plan, with what was already paid when the booklet is printed. */
    public function rows(): Collection
    {
        $loan = $this->booklet->loanApplication;
        $left = $this->total($loan);
        $date = $this->start($loan);

        return $loan->repayments->sortBy('installment_number')->values()->map(function ($one) use ($loan, &$left, &$date) {
            if ($date) {
                $date = match ($loan->repayment_frequency) {
                    'daily' => $date->copy()->addDay(), 'weekly' => $date->copy()->addWeek(), default => $date->copy()->addMonth(),
                };
            }
            $left = round($left - $one->effective_amount_due, 2);

            return [
                'number' => $one->installment_number, 'date' => $date ?? $one->due_date, 'amount' => (float) $one->effective_amount_due, 'left' => max(0, $left),
                'paid_on' => $one->amount_paid > 0 ? $one->paid_date : null, 'paid' => (float) $one->amount_paid,
            ];
        });
    }

    /** Before the money is handed over the plan is not fixed: the dates are those of a payment made today. */
    private function start(LoanApplication $loan): ?Carbon
    {
        return $loan->status === 'approved' ? ($this->paidOut ?? today())->copy() : null;
    }

    private function total(LoanApplication $loan): float
    {
        return round($loan->repayments->sum(fn ($one) => (float) $one->effective_amount_due), 2);
    }

    /** What the member pays above the exact cost because the installments are rounded up; it is settled with them at the end. */
    public function rounding(): float
    {
        $loan = $this->booklet->loanApplication;
        if (! $loan->uses_fixed_installments || ! $loan->duration_value) {
            return 0;
        }
        $exact = $loan->calculateRepayment($loan->amount_approved, 0, $loan->repayment_frequency, $loan->duration_value, $loan->amortization_method)['total_repayable'];

        return max(0, round($this->total($loan) - $exact, 2));
    }

    private function data(): array
    {
        $loan = $this->booklet->loanApplication;
        $member = $loan->user;
        $rows = $this->rows();
        $total = $this->total($loan);
        $lent = (float) ($loan->amount_approved ?: $loan->amount_applied);
        $rounding = $this->rounding();
        $score = LoanScore::of($loan);
        $photo = $member->profile_photo ? storage_path('app/public/' . $member->profile_photo) : null;

        return [
            'loan' => $loan, 'member' => $member, 'sacco' => $member->sacco, 'total' => $total, 'lent' => $lent, 'interest' => max(0, round($total - $lent - $rounding, 2)),
            'rounding' => $rounding,
            'installment' => (float) ($rows->first()['amount'] ?? 0), 'rows' => $rows, 'estimated' => $this->start($loan),
            'period' => ['daily' => ['jour', 'jours', 'chaque jour'], 'weekly' => ['semaine', 'semaines', 'chaque semaine']][$loan->repayment_frequency] ?? ['mois', 'mois', 'chaque mois'],
            'score' => $score && $score['final'] ? $score : null,
            'finished' => LoanApplication::where('user_id', $member->id)->where('status', 'completed')->where('id', '<', $loan->id)->count(),
            'photo' => $photo && is_file($photo) && filesize($photo) < 3_000_000 ? 'data:' . mime_content_type($photo) . ';base64,' . base64_encode(file_get_contents($photo)) : null,
            'loanCode' => self::qr($loan->application_number), 'memberCode' => self::qr($member->membership_number),
            'logo' => 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('logo-small.png'))),
        ];
    }

    /** Read by the scanner of the site: the number of the loan, or of the member. */
    private static function qr(string $text): string
    {
        return (new QRCode(new QROptions(['outputInterface' => QRGdImagePNG::class, 'outputBase64' => true, 'eccLevel' => EccLevel::M, 'scale' => 8, 'quietzoneSize' => 1, 'imageTransparent' => false])))->render($text);
    }
}
