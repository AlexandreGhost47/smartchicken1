<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommandeRequest;
use App\Http\Requests\UpdateCommandeRequest;
use App\Http\Resources\CommandeResource;
use App\Models\Commande;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommandeController extends Controller
{
    /**
     * Montant maximal autorisé pour total_commande DECIMAL(10,2).
     */
    private const MAX_TOTAL_CENTIMES = 9999999999;

    /**
     * Liste des commandes.
     *
     * Admin et gérant : toutes les commandes.
     * Autres utilisateurs : leurs propres commandes.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'statut_commande' => ['sometimes', 'in:en_attente,validee,livree,annulee'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();

        $commandes = Commande::with([
            'user',
            'lignes.produit',
        ])
            ->when(
                ! $user->hasRole(['admin', 'gerant']),
                fn ($query) => $query->where('user_id', $user->id)
            )
            ->when(
                isset($filters['statut_commande']),
                fn ($query) => $query->where(
                    'statut_commande',
                    $filters['statut_commande']
                )
            )
            ->latest()
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return CommandeResource::collection($commandes);
    }

    /**
     * Convertit un montant décimal en centimes entiers.
     *
     * Exemple : 1250.50 devient 125050.
     */
    private function convertirEnCentimes(string|int|float $montant): int
    {
        $montant = (string) $montant;

        $parties = explode('.', $montant);

        if (
            count($parties) > 2
            || ! ctype_digit($parties[0])
        ) {
            throw ValidationException::withMessages([
                'prix' => 'Le format du prix est invalide.',
            ]);
        }

        $partieDecimale = $parties[1] ?? '';

        if (
            ($partieDecimale !== '' && ! ctype_digit($partieDecimale))
            || strlen($partieDecimale) > 2
        ) {
            throw ValidationException::withMessages([
                'prix' => 'Le prix ne doit pas dépasser deux décimales.',
            ]);
        }

        $partieDecimale = str_pad(
            $partieDecimale,
            2,
            '0'
        );

        return ((int) $parties[0] * 100)
            + (int) $partieDecimale;
    }

    /**
     * Convertit les centimes en montant décimal.
     *
     * Exemple : 125050 devient 1250.50.
     */
    private function formaterMontant(int $centimes): string
    {
        return sprintf(
            '%d.%02d',
            intdiv($centimes, 100),
            $centimes % 100
        );
    }

    /**
     * Création d'une commande.
     *
     * Le stock n'est pas modifié à la création.
     * Le stock sera décrémenté uniquement lors de la validation.
     */
    public function store(StoreCommandeRequest $request)
    {
        $validated = $request->validated();

        $commande = DB::transaction(function () use (
            $request,
            $validated
        ) {
            $lignesDemandees = collect($validated['lignes']);

            // Charger les produits dans un ordre stable
            // et verrouiller leurs lignes pendant la transaction.
            $produits = Produit::whereIn(
                'id',
                $lignesDemandees->pluck('produit_id')
            )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($produits->count() !== $lignesDemandees->count()) {
                throw ValidationException::withMessages([
                    'lignes' => 'Un ou plusieurs produits sont introuvables.',
                ]);
            }

            $totalCentimes = 0;

            $lignes = [];

            foreach ($lignesDemandees as $ligne) {
                $produit = $produits->get(
                    $ligne['produit_id']
                );

                $quantite = (int) $ligne['quantite'];

                $prixCentimes = $this->convertirEnCentimes(
                    $produit->prix_produit
                );

                // Éviter un dépassement numérique avant multiplication.
                $centimesDisponibles = self::MAX_TOTAL_CENTIMES
                    - $totalCentimes;

                if (
                    $prixCentimes > 0
                    && $quantite > intdiv(
                        $centimesDisponibles,
                        $prixCentimes
                    )
                ) {
                    throw ValidationException::withMessages([
                        'lignes' => 'Le montant total de la commande dépasse la limite autorisée.',
                    ]);
                }

                $sousTotal = $prixCentimes * $quantite;

                $totalCentimes += $sousTotal;

                $lignes[] = [
                    'produit_id' => $produit->id,
                    'quantite' => $quantite,
                    'prix_unitaire' => $this->formaterMontant(
                        $prixCentimes
                    ),
                ];
            }

            // Création de la commande.
            $commande = $request->user()->commandes()->create([
                'date_commande' => $validated['date_commande']
                    ?? now()->toDateString(),

                'total_commande' => $this->formaterMontant(
                    $totalCentimes
                ),

                'statut_commande' => 'en_attente',
            ]);

            // Enregistrement des lignes de commande.
            $commande->lignes()->createMany($lignes);

            return $commande;
        });

        return (new CommandeResource(
            $commande->load([
                'user',
                'lignes.produit',
            ])
        ))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Consultation d'une commande.
     *
     * Le propriétaire, l'administrateur et le gérant
     * peuvent consulter la commande.
     */
    public function show(Request $request, Commande $commande)
    {
        $user = $request->user();

        $estProprietaire = (int) $commande->user_id === (int) $user->id;

        $estResponsable = $user->hasRole([
            'admin',
            'gerant',
        ]);

        abort_unless(
            $estProprietaire || $estResponsable,
            403,
            'Vous ne pouvez pas consulter cette commande.'
        );

        return new CommandeResource(
            $commande->load([
                'user',
                'lignes.produit',
            ])
        );
    }

    /**
     * Modification du statut d'une commande.
     *
     * Transitions autorisées :
     *
     * en_attente -> validee
     * en_attente -> annulee
     * validee -> livree
     * validee -> annulee
     *
     * La validation décrémente le stock.
     * L'annulation après validation restaure le stock.
     */
    public function update(
        UpdateCommandeRequest $request,
        Commande $commande
    ) {
        abort_unless(
            $request->user()->hasRole([
                'admin',
                'gerant',
            ]),
            403,
            'Vous ne pouvez pas modifier le statut de cette commande.'
        );

        $nouveauStatut = $request->validated()['statut_commande'];

        DB::transaction(function () use (
            $commande,
            $nouveauStatut
        ) {
            // Verrouiller la commande.
            $commandeVerrouillee = Commande::whereKey(
                $commande->id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $ancienStatut = $commandeVerrouillee->statut_commande;

            // Définir les transitions autorisées.
            $transitions = [
                'en_attente' => [
                    'validee',
                    'annulee',
                ],

                'validee' => [
                    'livree',
                    'annulee',
                ],

                'livree' => [],

                'annulee' => [],
            ];

            if (
                ! in_array(
                    $nouveauStatut,
                    $transitions[$ancienStatut] ?? [],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'statut_commande' => 'Cette transition de statut est interdite.',
                ]);
            }

            // Récupérer les lignes de commande.
            $lignes = $commandeVerrouillee->lignes()->get();

            // Verrouiller les produits dans un ordre stable.
            $produits = Produit::whereIn(
                'id',
                $lignes->pluck('produit_id')
            )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /*
             * CAS 1 : Validation de la commande.
             */
            if ($nouveauStatut === 'validee') {

                // Vérifier le stock de tous les produits.
                // Aucune quantité n'est encore modifiée ici.
                foreach ($lignes as $ligne) {
                    $produit = $produits->get(
                        $ligne->produit_id
                    );

                    if (! $produit) {
                        throw ValidationException::withMessages([
                            'stock' => "Le produit ID {$ligne->produit_id} est introuvable.",
                        ]);
                    }

                    if (
                        $produit->quantite_produit
                        < $ligne->quantite
                    ) {
                        throw ValidationException::withMessages([
                            'stock' => "Stock insuffisant pour le produit {$produit->label_produit}.",
                        ]);
                    }
                }

                // Décrémenter le stock après toutes les vérifications.
                foreach ($lignes as $ligne) {
                    $produit = $produits->get(
                        $ligne->produit_id
                    );

                    $produit->decrement(
                        'quantite_produit',
                        $ligne->quantite
                    );
                }
            }

            /*
             * CAS 2 : Annulation après validation.
             */
            if (
                $ancienStatut === 'validee'
                && $nouveauStatut === 'annulee'
            ) {
                foreach ($lignes as $ligne) {
                    $produit = $produits->get(
                        $ligne->produit_id
                    );

                    if (! $produit) {
                        throw ValidationException::withMessages([
                            'stock' => "Le produit ID {$ligne->produit_id} est introuvable.",
                        ]);
                    }

                    // Restaurer la quantité précédemment retirée.
                    $produit->increment(
                        'quantite_produit',
                        $ligne->quantite
                    );
                }
            }

            // Enregistrer le nouveau statut.
            $commandeVerrouillee->update([
                'statut_commande' => $nouveauStatut,
            ]);
        });

        // Retourner la commande actualisée.
        $commandeActualisee = Commande::with([
            'user',
            'lignes.produit',
        ])->findOrFail($commande->id);

        return new CommandeResource($commandeActualisee);
    }

    /**
     * Suppression d'une commande.
     *
     * Seul le propriétaire peut supprimer sa commande.
     * La commande doit être en attente.
     */
    public function destroy(Request $request, Commande $commande)
    {
        $estProprietaire = (int) $commande->user_id
            === (int) $request->user()->id;

        abort_unless(
            $estProprietaire,
            403,
            'Vous ne pouvez pas supprimer cette commande.'
        );

        abort_if(
            $commande->statut_commande !== 'en_attente',
            409,
            'Seules les commandes en attente peuvent être supprimées.'
        );

        $commande->delete();

        return response()->noContent();
    }
}
