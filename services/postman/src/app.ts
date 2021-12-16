import debug, {Debugger} from 'debug'
import {createServer} from 'http';
import {Server, Socket} from 'socket.io';
import {$axios} from './axios';
import {usersList} from './index';

const httpServer = createServer();
const io = new Server(httpServer, {
    path: '/ws',
    transports: ['websocket', 'polling'],
    cors: {
        origin: true
    }
});

const appLog: Debugger = debug('app')

appLog('App started.')

// io.use(async (socket, next) => {
//     console.log(socket.handshake.auth.token)
//     next()
// });

io.on('connection', (socket: Socket) => {
    const appLogClient: Debugger = appLog.extend('client-' + socket.id)
    appLog('Client ' + socket.id + ' connected.')

    // Сохраняю параметры подключения
    usersList.set(socket.id, {})
    $axios.get('/postman/connection', {
        headers: { Authorization: `Bearer ${socket.handshake.auth.token}` },
        params: {
            id: socket.id
        }
    }).catch((reason) => {
        appLog('%O', reason)
    })

    socket.on('disconnect', async () => {
        if (usersList.has(socket.id)) {
            usersList.delete(socket.id)
            appLog('Client ' + socket.id + ' disconnect.')
        }

        $axios.get('/postman/disconnect', {
            headers: { Authorization: `Bearer ${socket.handshake.auth.token}` },
            params: {
                id: socket.id
            }
        })
    })

    socket.on('message', async (data: any) => {
        appLogClient('%O', data)
        usersList.set(socket.id, data)
    })
});

httpServer.listen(process.env.WS_PORT || 4040);
