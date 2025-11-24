<template>
  <div class="app-container">
    <div>
      <div class="t_header">
        <div>
          星期/时段
        </div>
        <div>
          <div>
            上午
          </div>
          <div class="t_hour">
            <div>0</div>
            <div>1</div>
            <div>2</div>
            <div>3</div>
            <div>4</div>
            <div>5</div>
            <div>6</div>
            <div>7</div>
            <div>8</div>
            <div>9</div>
            <div>10</div>
            <div>11</div>
          </div>
        </div>
        <div>
          <div>
            下午
          </div>
          <div class="t_hour">
            <div>12</div>
            <div>13</div>
            <div>14</div>
            <div>15</div>
            <div>16</div>
            <div>17</div>
            <div>18</div>
            <div>19</div>
            <div>20</div>
            <div>21</div>
            <div>22</div>
            <div>23</div>
          </div>
        </div>
      </div>
      <div class="day">
        <div>星期一</div>
        <div>0</div>
        <div>1</div>
        <div>2</div>
        <div>3</div>
        <div>4</div>
        <div>5</div>
        <div>6</div>
        <div>7</div>
        <div>8</div>
        <div>9</div>
        <div>10</div>
        <div>11</div>
        <div>12</div>
        <div>13</div>
        <div>14</div>
        <div>15</div>
        <div>16</div>
        <div>17</div>
        <div>18</div>
        <div>19</div>
        <div>20</div>
        <div>21</div>
        <div>22</div>
        <div>23</div>
      </div>
    </div>
  </div>
</template>
<script>
export default {
  name: 'TimeController',
  data() {
    return {

    }
  }
}
</script>

  <style scoped >
  div{
    border: 1px solid #dbdbd8;
  }
  .t_header{
    display: flex;
  }
  .t_hour{
    display: flex;
  }
  .day{
    display: flex;
  }
  </style>

