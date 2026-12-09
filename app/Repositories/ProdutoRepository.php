<?php

namespace App\Repositories;

use App\Models\Produto;
use App\Interfaces\RepositoryInterface;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProdutoRepository implements RepositoryInterface
{
    public function all(): Collection
    {
        return Produto::all();
    }

    public function findById(int $id): ?Produto
    {
        return Produto::findOrfail($id)->load('promocoes', 'fornecedor.estado.regiao');
    }

    public function create(array $data): Produto
    {
        try {
            if (!isset($data['imagem']) && !isset($data['video']))
                return Produto::create($data);

            $novoProduto = Produto::make($data);

            DB::beginTransaction();
            $novoProduto->save();
            if (isset($data['imagem'])) {
                $novoProduto->medias()->create([
                    'source' => $data['imagem']['url'],
                    'public_id'=> $data['imagem']['public_id']
                ]);
            }

            if (isset($data['video'])) {
                $novoProduto->medias()->create([
                    'source' => $data['video']
                ]);
            }
            $novoProduto->load('medias');
            $novoProduto->refresh();
            return $novoProduto;
        } catch (Exception $error) {
            DB::rollBack();
            throw $error;
        }finally{
            DB::commit();
        }
    }

    public function filter(Request $request): ?Collection
    {
        $importado = $request->has('importado') ? $request->importado : 0;
        $min = $request->has('min') ? $request->min : 1;
        $max = $request->has('max') ? $request->max : 99999;
        $queryBuilderFilter = Produto::with('fornecedor.estado.regiao');
        $request->has('nome') && $queryBuilderFilter->where('nome', 'like', "%$request->nome%");
        $request->hasAny(['min', 'max']) && $queryBuilderFilter->whereBetween('preco', [$min, $max]);
        $request->has('regiao') && $queryBuilderFilter->porRegiao($request->regiao);
        $request->has('importado') && $queryBuilderFilter->importados($importado);
        return $queryBuilderFilter->get();
    }
}
