<?php

namespace ORM\Relations;

class HasOne extends Relation
{
    public function get()
    {
        return $this->related::where(
            $this->foreignKey,
            $this->parent->{$this->localKey}
        )->first();
    }
}
