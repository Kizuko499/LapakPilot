<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::today()->setTime(12, 0));
    }

    /** Masuk sebagai penjual demo hasil seeder, pemilik toko pertama. */
    protected function sebagaiPenjualDemo(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pemilik@berkahsneakers.id')->firstOrFail());
    }

    /** Masuk sebagai pembeli demo hasil seeder. */
    protected function sebagaiPembeliDemo(): void
    {
        $this->actingAs(\App\Models\User::where('email', 'pembeli@contoh.id')->firstOrFail());
    }
    //
}
