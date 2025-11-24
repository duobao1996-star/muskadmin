<?php

namespace app\supplier\face;

interface PayInterface
{

    public function create($param);

    public function query($param, $passageWayDevConfig);

    public function notice($param);

    public function toToFail($param);

    public function balance();


}
