<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/p5.js/1.4.2/p5.min.js"></script>
    <style>
        body { margin: 0; display: flex; justify-content: center; align-items: center; height: 100vh; background: #1a1a1a; }
        canvas { display: block; }
        #score { position: absolute; top: 10px; left: 10px; color: white; font-family: Arial, sans-serif; font-size: 20px; }
        #highScore { position: absolute; top: 40px; left: 10px; color: white; font-family: Arial, sans-serif; font-size: 16px; }
    </style>
</head>
<body>
    <div id="score">Score: 0</div>
    <div id="highScore">High Score: 0</div>
    <script>
        let snake;
        let food;
        let powerUp;
        let score = 0;
        let highScore = localStorage.getItem('highScore') ? parseInt(localStorage.getItem('highScore')) : 0;
        let gridSize = 20;
        let rows, cols;

        function setup() {
            let canvasWidth = Math.min(windowWidth * 0.8, 400);
            let canvasHeight = Math.min(windowHeight * 0.8, 400);
            createCanvas(canvasWidth, canvasHeight);
            rows = floor(height / gridSize);
            cols = floor(width / gridSize);
            frameRate(10);
            snake = new Snake();
            food = new Food();
            powerUp = new PowerUp();
        }

        function draw() {
            background(51);
            snake.update();
            snake.show();
            food.show();
            powerUp.show();
            if (snake.eat(food)) {
                score += 10;
                food = new Food();
            }
            if (snake.eat(powerUp)) {
                score += 50;
                powerUp = new PowerUp();
            }
            document.getElementById('score').textContent = `Score: ${score}`;
            if (score > highScore) {
                highScore = score;
                localStorage.setItem('highScore', highScore);
                document.getElementById('highScore').textContent = `High Score: ${highScore}`;
            }
            if (snake.endGame()) {
                score = 0;
                snake = new Snake();
                food = new Food();
                powerUp = new PowerUp();
            }
        }

        function keyPressed() {
            if (keyCode === UP_ARROW && snake.yspeed !== 1) {
                snake.dir(0, -1);
            } else if (keyCode === DOWN_ARROW && snake.yspeed !== -1) {
                snake.dir(0, 1);
            } else if (keyCode === LEFT_ARROW && snake.xspeed !== 1) {
                snake.dir(-1, 0);
            } else if (keyCode === RIGHT_ARROW && snake.xspeed !== -1) {
                snake.dir(1, 0);
            }
        }

        function touchMoved() {
            let touchX = mouseX;
            let touchY = mouseY;
            let snakeX = snake.x * gridSize;
            let snakeY = snake.y * gridSize;
            if (touchX > width / 2 && snake.xspeed !== -1) snake.dir(1, 0);
            else if (touchX < width / 2 && snake.xspeed !== 1) snake.dir(-1, 0);
            else if (touchY > height / 2 && snake.yspeed !== -1) snake.dir(0, 1);
            else if (touchY < height / 2 && snake.yspeed !== 1) snake.dir(0, -1);
            return false;
        }

        class Snake {
            constructor() {
                this.x = floor(cols / 2);
                this.y = floor(rows / 2);
                this.xspeed = 1;
                this.yspeed = 0;
                this.total = 1;
                this.tail = [];
            }

            dir(x, y) {
                this.xspeed = x;
                this.yspeed = y;
            }

            update() {
                for (let i = 0; i < this.tail.length - 1; i++) {
                    this.tail[i] = this.tail[i + 1];
                }
                if (this.total >= 1) {
                    this.tail[this.total - 1] = createVector(this.x, this.y);
                }

                this.x = (this.x + this.xspeed + cols) % cols;
                this.y = (this.y + this.yspeed + rows) % rows;

                for (let i = 0; i < this.tail.length; i++) {
                    if (this.x === this.tail[i].x && this.y === this.tail[i].y) {
                        this.total = 1;
                        this.tail = [];
                    }
                }
            }

            show() {
                fill(0, 255, 0);
                rect(this.x * gridSize, this.y * gridSize, gridSize - 2, gridSize - 2);
                for (let i = 0; i < this.tail.length; i++) {
                    rect(this.tail[i].x * gridSize, this.tail[i].y * gridSize, gridSize - 2, gridSize - 2);
                }
            }

            eat(foodItem) {
                let d = dist(this.x, this.y, foodItem.x, foodItem.y);
                if (d < 1) {
                    this.total++;
                    return true;
                }
                return false;
            }

            endGame() {
                for (let i = 0; i < this.tail.length; i++) {
                    if (this.x === this.tail[i].x && this.y === this.tail[i].y) {
                        return true;
                    }
                }
                return false;
            }
        }

        class Food {
            constructor() {
                this.pickLocation();
            }

            pickLocation() {
                this.x = floor(random(cols));
                this.y = floor(random(rows));
                for (let i = 0; i < snake.tail.length; i++) {
                    if (this.x === snake.tail[i].x && this.y === snake.tail[i].y) {
                        this.pickLocation();
                        break;
                    }
                }
            }

            show() {
                fill(255, 0, 0);
                rect(this.x * gridSize, this.y * gridSize, gridSize - 2, gridSize - 2);
            }
        }

        class PowerUp {
            constructor() {
                this.pickLocation();
                this.timer = frameCount + 300;
            }

            pickLocation() {
                this.x = floor(random(cols));
                this.y = floor(random(rows));
                for (let i = 0; i < snake.tail.length; i++) {
                    if (this.x === snake.tail[i].x && this.y === snake.tail[i].y) {
                        this.pickLocation();
                        break;
                    }
                }
            }

            show() {
                if (frameCount < this.timer) {
                    fill(0, 0, 255);
                    rect(this.x * gridSize, this.y * gridSize, gridSize - 2, gridSize - 2);
                } else {
                    this.pickLocation();
                    this.timer = frameCount + 300;
                }
            }
        }
    </script>
</body>
</html>