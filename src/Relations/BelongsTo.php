<?php

namespace ORM\Relations;

class BelongsTo extends Relation
{
    public function get()
    {
        $related = new $this->related;
        return $this->related::where(
            $this->localKey,
            $this->parent->{$this->foreignKey}
        )->first();
    }
}
