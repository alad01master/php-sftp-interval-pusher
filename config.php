<?php
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'FTP_test',
        'user' => 'test_user',
        'pass' => 'StrongP@ssword123'
    ],
    'ftp' => [
        'host' => 'eu-central-1.sftpcloud.io',
        'user' => '65f39d29fff2419085f5597c509c5afa',
        'pass' => 'STSTrm2XzlUR1r6rI1guslk0etS7pXTo'
    ],
    'sftp' => [
        'host' => 'eu-central-1.sftpcloud.io',
        'user' => '6949a6d37c3841d1aaa64a0087b24fa5',
        'pass' => 'nODqYKVZ1lusgZeJAZgUjDVSeRsYt35b',
        'port' => '22'
    ]
];  

/*
path: /home/paas/CUS_T_IVR/
floating ip (prod): 172.30.20.187
prod: 172.30.20.164, 172.30.20.165, port 22
testbed: 172.30.21.21, port 22
method: sftp push

the SFTP credential: 
172.30.20.187 (prod)
paas
Maxis@1234567890
 
172.30.21.21 (testbed)
paas
Image0@Huawei123


*/
?>
