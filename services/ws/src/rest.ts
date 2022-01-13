import { usersList } from "./index";

const express = require('express'),
    app = express(),
    fs = require('fs')

const host = '0.0.0.0'
const port = 4041

app.use(express.json())
app.use(express.urlencoded({extended: true}))

let file = 'data.json'

if ((process.env.NODE_ENV = 'test')) file = 'data-test.json'


app.route('/api/users')
    .get((req, res) => {
        console.log(Object.entries(usersList))
        return res.status(200).send({
            count: usersList.size,
            items: usersList
        })
    })

app.route('/api/state')
    .get((req, res) => {

        if (!usersList.has(req.query.id)) {
            return res
                .status(404)
                .send({
                    message: 'Not found'
                })
        }

        return res
            .status(200)
            .send(usersList.get(req.query.id))

    })

app.listen(port, host, () =>
    console.log(`Server listens http://${host}:${process.env.WS_PORT || 4041}`)
)