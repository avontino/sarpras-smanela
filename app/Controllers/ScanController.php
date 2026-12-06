<?php

class ScanController
{
    public function index()
    {
        Auth::requireLogin();
        View::render('scan/index', [
            'pageTitle' => 'Scan QR Aset',
        ]);
    }
}
