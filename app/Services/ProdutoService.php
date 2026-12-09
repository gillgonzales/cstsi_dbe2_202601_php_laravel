<?php

namespace App\Services;

use Exception;
use App\Models\Produto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Interfaces\RepositoryInterface;

class ProdutoService
{
    private $storagePath = 'produtos/';

    public function __construct(
        protected RepositoryInterface $repository
    ){}

    private function handleUploadImage(UploadedFile $produtoImage): array | null
    {
        $hashedImageName = $produtoImage->hashName();
       if (!Storage::putFile($this->storagePath, $produtoImage))
            throw new Exception("Erro ao salvar imagem do produto!!");

        $public_id = $this->storagePath."/$hashedImageName";
        $url = Storage::url($public_id);

        if(!$url) throw new Exception("Erro ao salvar imagem $public_id em Cloudnary!!");

        return compact('url','public_id');
    }

    public function create( array $produtoData ): Produto {

        if (isset($produtoData['imagem']))
             $produtoData['imagem'] = $this->handleUploadImage($produtoData['imagem']);

        return $this->repository->create($produtoData);
    }
  }
