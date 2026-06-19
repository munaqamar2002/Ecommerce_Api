<?php

use Illuminate\Support\Facades\Route;



Route::get('/create-storage-link', function () {
    $target = storage_path('app/public');
    $link = public_path('storage');
    if (file_exists($link)) {
        return 'Symbolic link already exists.';
    }
    try {
        echo "$target --- $link";
        symlink($target, $link);
        return 'Symbolic link created successfully!';
    } catch (\Exception $e) {
        return 'Failed to create symbolic link: ' . $e->getMessage();
    }
});



Route::get('/', function () {
    return view('welcome');
});
