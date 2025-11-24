<?php

namespace app\supplier\face;

interface OrderInterface
{

    public function create($param,$passageWayDevConfig);
    public function query($param,$passageWayDevConfig);
    public function notice($param);

}
