<?php

namespace app\admin\controller;


class Demo
{
    public function index(){


        $res = [683031575549447223,
         683031575549447223,
         683031575549447223,
         683031575549447223,
         683031575549447223,
         683031575549447223,
         683080217492719493,
         683080217492719493,
         683080217492719493,
         683080217492719493,
         683082407770852214,
         683082407770852214,
         683080217492719493,
         683082407770852214,
         683082407770852214,
         683080217492719493,
         683084530189340086,
         683084530189340086,
         683082407770852214,
         683084530189340086,
         683084530189340086,
         683082407770852214,
         683084530189340086,
         683087524758815379,
         683087524758815379,
         683087524758815379,
         683084530189340086,
         683087524758815379,
         683087524758815379,
         683091037580689537,
         683091250336760529,
         683091037580689537,
         683087524758815379,
         683091250336760529,
         683091037580689537,
         683091250336760529,
         683092283087652868,
         683092283087652868,
         683091037580689537,
         683092646918360000,
         683091250336760529,
         683092646918360000,
         683092283087652868,
         683093059713368120,
         683093059713368120,
         683093411481258733,
         683092646918360000,
         683091037580689537,
         683093411481258733,
         683091250336760529,
         683092283087652868,
         683093059713368120,
         683092646918360000,
         683093411481258733,
         683094203508458512,
         683094203508458512,
         683093059713368120,
         683092283087652868,
         683091037580689537,
         683093411481258733,
         683094203508458512,
         683091250336760529,
         683092646918360000,
         683093059713368120,
         683094203508458512,
         683093411481258733,
         683092283087652868,
         683092646918360000,
         683094203508458512,
         683093059713368120,
         683093411481258733,
         683094203508458512,
         683110997270988033,
         683110997270988033,
         683110997270988033,
         683110997270988033,
         683110997270988033,
         683110997270988033,
         683115434920117844,
         683115434920117844,
         683115434920117844,
         683115434920117844,];
        $a = array_unique($res);
        dd($a);


       $resString =  '{"transaction":"864c5319-8ba2-4be5-a255-a269c0c83369","amount":20,"expires_at":"2024-10-03T04:57:23.000000Z","qrcode":"00020101021226900014br.gov.bcb.pix2568pix.sicoob.com.br\/qr\/payload\/v2\/b59419ca-13d8-4c52-83f7-88cccedaf7055204000053039865802BR5925CHRISTOPHER MATHEUS FLORE6013Nao_informado62070503***63047083","qrcodeImage":"data:image\/png;base64,iVBORw0KGgoAAAANSUhEUgAAAR0AAAEdCAIAAAC+CCQsAAAABnRSTlMA\/wD\/AP83WBt9AAAACXBIWXMAAA7EAAAOxAGVKw4bAAAIUUlEQVR4nO3dQY7juBJF0Z8fvf8tV8+FBgGCNyhl4ZypbUl21QPBSDL48+fPn\/8Bqf+\/\/QDwF5Ir6MkV9OQKenIFPbmCnlxBT66gJ1fQkyvoyRX05Ap6cgU9uYKeXEFPrqAnV9CTK+jJFfT+Ofnwz89P9Rxr6yYc68d4fPbx5q32HlufvfbjPKy\/70euvPXTzX2jtZPWL8Yr6MkV9OQKenIFvaO6xUPY4nM9Nz2pH2yVMcJCxdx91+YKM1vlhGvVlBPhUxmvoCdX0JMr6MkV9Mq6xcPWLPBk9nkyyw\/LCR9ZQ3Byo7B8EtY8tlz7X7dmvIKeXEFPrqAnV9AbrFvMWc96t2auc9tG3ppAzy2SOLnvlr\/gbF7jFfTkCnpyBT25gt6vrFu8Ndue2xnxVjOMtZPf+WTLyV\/AeAU9uYKeXEFPrqA3WLd4azIaVjXCifuWuWUfW0tVTioTYVVjy0dKIMYr6MkV9OQKenIFvbJu8c0TNOZefZjrYDE3y3946+yVk89+c6mK8Qp6cgU9uYKeXEHvqG7xkb9tr107T2TrvlvCNSJzJ4Zs+UgvkDnGK+jJFfTkCnpyBb2jusXc4RRzZ4quLzXnV6whCLd+bL36EP44b\/1nMF5BT66gJ1fQkyvoDa63uNbgYW6RRPjma8d8zNU83joG9trGn3CJjPEKenIFPbmCnlxB715\/i7kFFifmZvlhNeXaHpMtc2WbE3NdRrYYr6AnV9CTK+jJFfR+PnLqx1t9G+dmzFvC0zc+0oUivO+Juf4la8Yr6MkV9OQKenIFvdf6W5xcauupwi0JW04+e\/KQJ1tOtvZNfLOZ5kfObTFeQU+uoCdX0JMr6L12nkj42bkzMsKdL2HHjrW5NQTX1luERaywhesW4xX05Ap6cgU9uYLe0T6Ra4dEXPtL\/9yOjLdOWL22kGXLW9s3rq0RMV5BT66gJ1fQkyvolf0tTubTc6dRPFw7Q3WuMvHWq1ve2kUy959wi\/EKenIFPbmCnlxBrzxP5GQSfK2p5cnGkLVrZZsT18o2W\/e9dprMtbKN8Qp6cgU9uYKeXEHv3jmo13YZrF3bGfHWXHzrzXOFivV91046lFzbcrJmvIKeXEFPrqAnV9ArzxP5ZgvItzoznhzV8fCRLSfhU4U3euvfd814BT25gp5cQU+uoDfY32LLWxsl1q7d9yPdIL7p2g4j+0Tg0+QKenIFPbmCXrlPZMvcKRjh7PPaGSgnNzqpecydcrK+78mb119h\/VTXll8Yr6AnV9CTK+jJFfReq1usnUxGwyny+s3XKhMn\/R5OzLW7eGv7xrXHMF5BT66gJ1fQkyvolftEnpf+5GT0WlXj4dqv8dY\/6NwPG7q2Usd4BT25gp5cQU+uoHevL+e1LQnhfd\/qb3Hya8z1e9h6c1iZuHYETFjyMV5BT66gJ1fQkyvoDe4TuXbS6dxJFnMNHraE9aGtG5345jkma9ZbwKfJFfTkCnpyBb1f2d9ibW6WP1dNWZtrLfpwbXPHyaXeOhFmi\/EKenIFPbmCnlxBb7Bu8ZEdGSd\/+F87KXKER4SsfeSk05PHmPsK+nLCbyJX0JMr6MkV9I76cn6kacG1LhQP4VNdO3D15LNzR6JsCbturK9snwh8i1xBT66gJ1fQK9dbXFvAP1cSmOvKsH7ztRNHT8w1lji50bWunVuMV9CTK+jJFfTkCnpl3WJr8j033Qx7VHzkDNUT12bqW9469CR8jDXjFfTkCnpyBT25gt5rfTnn2k6svdVc8mS9xYnwINCP1GmutUI5YbyCnlxBT66gJ1fQO+pvsXenru\/CW2eZnlx5yzfXeYSbaD6yzGX92RPGK+jJFfTkCnpyBb3BusVcM81rp6Re+wphr8lrVY25Msav6EO6ZryCnlxBT66gJ1fQu7dPZG5+ub7RtfUW1woGYZ\/KazWAa9uC5rZ+bDFeQU+uoCdX0JMr6N2rW5xMc7de\/cjOl7D0cuJaceWkFBGuxlhf+RrjFfTkCnpyBT25gt5R3eLkz+TfPEHjreMnTnZkrN\/81n6cE3Mln2vfyHgFPbmCnlxBT66g99F9ImtzuwzCfg9biwbe6jOxvtTJY6xf\/UhfTueJwG8iV9CTK+jJFfSO6hYni\/9Prrx2bfvGW8sRHuYe41qviLDm8XDtfN0H4xX05Ap6cgU9uYJeeZ7IWw0xT4TLEd5y7TzSrftuCX\/2t07QfTBeQU+uoCdX0JMr6A3WLdbCqsbc2Z4nnw0LBtdm22vhV\/jIY8w9pPEKenIFPbmCnlxB76hu8VahYutG15olrD\/7cG3pxty0\/tqrc+bKGMYr6MkV9OQKenIFvXK9xTXhgoNruyoewhnzR5ZBrF071mRuxcwW4xX05Ap6cgU9uYJeeQ7qnK0GoGtzqwROnmrtWlOKa2smrh1NsnXlkPEKenIFPbmCnlxBrzwH9VqrjGsdP+e6I1zrQ3ptYcdJSeCtrqxzVzZeQU+uoCdX0JMr6JV1i4e\/bzK6Fk7rw2UBc7tIrq3VCH+Na400jFfQkyvoyRX05Ap6g3WLOeFWiK0rb91o7s0f2Rmx9Y3C1hEfaXi6ZryCnlxBT66gJ1fQ+5V1i61Z71YN4GQuvn41LDZcO4xj7lSXrc8+fGQdz5rxCnpyBT25gp5cQW+wbjE3ZQy7X6yv\/FY\/0PWNtrZRhHs9tpzsi9n62U9qPHP\/RY1X0JMr6MkV9OQKekfnoL51nsjcoZrXTtG8tqnk5M1bfsVZJOGN1oxX0JMr6MkV9OQKekd1C+A\/Ga+gJ1fQkyvoyRX05Ap6cgU9uYKeXEFPrqAnV9CTK+jJFfTkCnpyBT25gp5cQU+uoCdX0JMr6P0LB+qJm2d5DiMAAAAASUVORK5CYII="}';

           $res = json_decode($resString,1);
           $path = public_path(). '/image/'.date('Ymd').'/';
           $name = uniqid().'.png';
           $netAddress = '/image/'.date('Ymd').'/'.$name;
           $fullPath = $path.$name;
           if (!file_exists($path)){
               mkdirs($path);
           }

        base64ToImage($res['qrcodeImage'],$fullPath);
        dd($res);

        $tempImg = "./qr01.png";



        $image = imagecreatefrompng($tempImg);
        $resized_image = imagecreatetruecolor(260, 260); // 创建一个新的缩略图
        imagecopyresampled($resized_image, $image, 0, 0, 0, 0, 260, 260, imagesx($image), imagesy($image)); // 将原始图像重采样到缩略图中
        imagepng($resized_image, $tempImg);



        $secondImage= imagecreatefrompng($tempImg);
        $firstImage = imagecreatefromjpeg('1.jpg');

        imagecopymerge($firstImage, $secondImage, 190, 220, 0, 0, imagesx($secondImage), imagesy($secondImage),100);

        imagejpeg($firstImage, time().'qrafter.jpg');
    }

}


