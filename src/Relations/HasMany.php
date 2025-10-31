<?php

namespace ORM\Relations;

class HasMany extends Relation
{
    public function get()
    {
        return $this->related::where(
            $this->foreignKey,
            $this->parent->{$this->localKey}
        )->get();
    }
}
