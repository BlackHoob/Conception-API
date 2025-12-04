<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;

class ProductController extends AbstractController
{
    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

  
    // Pagination
    //Cette route permet de récupérer les produits par pages
    #[Route('/products/pagination', name: 'products_pagination', methods: ['GET'])]
    public function pagination(Request $request, SerializerInterface $serializer): JsonResponse
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $qb = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        $items = $qb->getQuery()->getResult();

        $total = $this->em->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Product::class, 'p')
            ->getQuery()
            ->getSingleScalarResult();

        $data = [
            'page' => $page,
            'limit' => $limit,
            'totalItems' => (int) $total,
            'totalPages' => ceil($total / $limit),
            'items' => json_decode($serializer->serialize($items, 'json', ['groups' => 'product:read']), true),
        ];

        return new JsonResponse($data);
    }

    
    // Tri
    
    #[Route('/products/sort', name: 'products_sort', methods: ['GET'])]
    public function sort(Request $request, SerializerInterface $serializer): JsonResponse
    {
        $sort = $request->query->get('sort', 'id'); 
        $order = 'ASC';
        $field = $sort;

        if (str_starts_with($sort, '-')) {
            $order = 'DESC';
            $field = substr($sort, 1);
        }

        $allowedFields = ['name', 'price', 'createdAt'];
        if (!in_array($field, $allowedFields)) {
            return new JsonResponse(['error' => 'Le champ de tri non autorisé'], 400);
        }

        $items = $this->em->getRepository(Product::class)
            ->findBy([], [$field => $order]);

        $data = json_decode($serializer->serialize($items, 'json', ['groups' => 'product:read']), true);

        return new JsonResponse($data);
    }

    
    // Filtrage
    
    #[Route('/products/filter', name: 'products_filter', methods: ['GET'])]
    public function filter(Request $request, SerializerInterface $serializer): JsonResponse
    {
        $qb = $this->em->createQueryBuilder()->select('p')->from(Product::class, 'p');

        // Filtrer par catégorie
        $categoryId = $request->query->get('category');
        if ($categoryId) {
            $qb->andWhere('p.category = :cat')->setParameter('cat', $categoryId);
        }

        // Filtrer par prix
        $priceMin = $request->query->get('priceMin');
        if ($priceMin !== null) {
            $qb->andWhere('p.price >= :min')->setParameter('min', $priceMin);
        }

        $priceMax = $request->query->get('priceMax');
        if ($priceMax !== null) {
            $qb->andWhere('p.price <= :max')->setParameter('max', $priceMax);
        }

        $items = $qb->getQuery()->getResult();

        $data = json_decode($serializer->serialize($items, 'json', ['groups' => 'product:read']), true);

        return new JsonResponse($data);
    }

    
    // Projection des champs
    
    #[Route('/products/fields', name: 'products_fields', methods: ['GET'])]
    public function fields(Request $request, SerializerInterface $serializer): JsonResponse
    {
        $fields = explode(',', $request->query->get('fields', 'id,name,price'));

        $qb = $this->em->createQueryBuilder()->select('p')->from(Product::class, 'p');

        $items = $qb->getQuery()->getResult();

        $serialized = [];
        foreach ($items as $item) {
            $row = [];
            foreach ($fields as $field) {
                $getter = 'get' . ucfirst($field);
                if (method_exists($item, $getter)) {
                    $row[$field] = $item->$getter();
                }
            }
            $serialized[] = $row;
        }

        return new JsonResponse($serialized);
    }

    
    // Inclusion de la catégorie
    
    #[Route('/products/include-category', name: 'products_include_category', methods: ['GET'])]
    public function includeCategory(Request $request, SerializerInterface $serializer): JsonResponse
    {
        $include = $request->query->get('include', '');
        $qb = $this->em->createQueryBuilder()->select('p')->from(Product::class, 'p');

        if ($include === 'category') {
            $qb->join('p.category', 'c')->addSelect('c');
        }

        $items = $qb->getQuery()->getResult();

        $data = json_decode($serializer->serialize($items, 'json', ['groups' => 'product:read']), true);

        return new JsonResponse($data);
    }
}



?>