<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Entité représentant une catégorie de produits.
 * Renommée en 'Category' pour suivre les conventions (sans 'h').
 */
#[ORM\Entity]
#[ORM\Table(name: 'category')] // Nom de table standardisé
class Category 
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')] // Type de colonne explicite
    private ?int $id = null;

    #[ORM\Column(length: 255)] // Le nom de la colonne par défaut sera 'name'
    private ?string $name = null;

    #[ORM\Column(type: 'text', nullable: true)] // Utilisation de 'text' pour les descriptions longues
    private ?string $description = null;

    /**
     * Optionnel: Ajout d'une collection pour la relation OneToMany avec Product,
     * pour compléter l'entité selon les bonnes pratiques.
     */
    #[ORM\OneToMany(mappedBy: 'category', targetEntity: Product::class)]
    private Collection $products;

    public function __construct()
    {
        // Initialisation de la collection pour la relation
        $this->products = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    // Pas de setId pour les IDs générés

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    /**
     * @return Collection<int, Product>
     */
    public function getProducts(): Collection
    {
        return $this->products;
    }

    public function addProduct(Product $product): self
    {
        if (!$this->products->contains($product)) {
            $this->products->add($product);
            $product->setCategory($this);
        }

        return $this;
    }

    public function removeProduct(Product $product): self
    {
        if ($this->products->removeElement($product)) {
            // set the owning side to null (unless already changed)
            if ($product->getCategory() === $this) {
                $product->setCategory(null);
            }
        }

        return $this;
    }
}