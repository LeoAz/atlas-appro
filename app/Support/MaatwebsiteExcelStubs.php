<?php

// Lightweight stubs to avoid fatal errors if maatwebsite/excel isn't installed yet.
// These stubs will be ignored when the real package is present because of the conditional checks.

namespace Maatwebsite\Excel\Concerns {
    if (!interface_exists(FromQuery::class)) {
        interface FromQuery { public function query(); }
    }
    if (!interface_exists(WithHeadings::class)) {
        interface WithHeadings { public function headings(): array; }
    }
    if (!interface_exists(WithMapping::class)) {
        interface WithMapping { public function map($row): array; }
    }
    if (!interface_exists(WithEvents::class)) {
        interface WithEvents { public function registerEvents(): array; }
    }
    if (!interface_exists(ShouldAutoSize::class)) {
        interface ShouldAutoSize {}
    }
}

namespace Maatwebsite\Excel\Events {
    if (!class_exists(AfterSheet::class)) {
        class AfterSheet {
            public $sheet;
            public function __construct($sheet) { $this->sheet = $sheet; }
        }
    }
}
