<?php
namespace App\Http\Controllers;

use App\Models\{CourierProfile, Provider, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};

/** Les fichiers sont sur le disque privé : aucun lien public, seul l'administrateur les télécharge. */
class DocumentController
{
    public function mine(Request $r)
    {
        return DB::table('documents')->where('user_id', $r->user()->id)->get(['type', 'updated_at']);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'type' => 'required|in:piece_identite,justificatif',
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);
        $id = $r->user()->id;
        $roles = $r->user()->roles();
        abort_unless(array_intersect($roles, ['PRESSING', 'LIVREUR']), 403, 'Accès refusé.');
        $approved = Provider::where('owner_id', $id)->where('validation_status', 'approved')->exists()
            || CourierProfile::where('user_id', $id)->where('validation_status', 'approved')->exists();
        $key = ['user_id' => $id, 'type' => $data['type']];
        $old = DB::table('documents')->where($key)->value('path');
        abort_if($approved && $old, 409, 'Compte approuvé : contactez l’administrateur pour remplacer ce document.');

        $path = $r->file('file')->store("documents/$id", 'local');
        DB::table('documents')->updateOrInsert($key, ['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
        if ($old) {
            Storage::disk('local')->delete($old);
        }
        return response()->noContent(201);
    }

    public function ofUser(User $user)
    {
        return DB::table('documents')->where('user_id', $user->id)->get(['id', 'type']);
    }

    public function download(int $document)
    {
        $row = DB::table('documents')->find($document);
        abort_unless($row, 404);
        return Storage::disk('local')->download($row->path, $row->type.'.'.pathinfo($row->path, PATHINFO_EXTENSION));
    }
}
